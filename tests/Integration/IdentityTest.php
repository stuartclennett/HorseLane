<?php
declare(strict_types=1);

namespace HorseLane\Tests\Integration;

use HorseLane\Database\{Migration, Migrator};
use HorseLane\Identity\{IdentityService, SyntheticDelivery};
use HorseLane\Tests\Support\DatabaseTestCase;
use InvalidArgumentException;
use PDOException;
use RuntimeException;

final class IdentityTest extends DatabaseTestCase
{
    private IdentityService $identity;
    private SyntheticDelivery $delivery;
    private int $now = 2000000000;
    private int $auditStart;
    private array $oldBuckets;
    private string $email;
    private string $rateKey;
    private const string PASSWORD = 'Fictional meadow gate passphrase 2033.';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        (new Migrator(self::$pdo))->run(Migration::catalogue(dirname(__DIR__, 2) . '/database/migrations'));
    }

    protected function setUp(): void
    {
        $this->now = 2000000000;
        $this->email = 'm2-identity-' . bin2hex(random_bytes(6)) . '@m2-fixture.example';
        $this->auditStart = (int) self::$pdo->query('SELECT COALESCE(MAX(id),0) FROM identity_audit_events')->fetchColumn();
        $this->oldBuckets = self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(\PDO::FETCH_COLUMN);
        $this->delivery = new class implements SyntheticDelivery {
            public array $messages = [];
            public bool $fail = false;
            public function send(string $purpose, #[\SensitiveParameter] string $email, #[\SensitiveParameter] string $code): void
            {
                if ($this->fail) { throw new RuntimeException('Synthetic transport unavailable.'); }
                $this->messages[] = ['purpose' => $purpose, 'email' => $email, 'code' => $code];
            }
        };
        $this->rateKey = random_bytes(32);
        $this->identity = new IdentityService(self::$pdo, $this->delivery, $this->rateKey, fn(): int => $this->now);
    }

    protected function tearDown(): void
    {
        if (self::$pdo->inTransaction()) { self::$pdo->rollBack(); }
        // Only the designated guarded synthetic schema and this class's fixture namespace.
        self::$pdo->prepare('DELETE FROM identity_audit_events WHERE id>?')->execute([$this->auditStart]);
        $ids = self::$pdo->query("SELECT id,person_id FROM accounts WHERE login_email_key LIKE 'm2-identity-%@m2-fixture.example'")->fetchAll();
        foreach ($ids as $row) {
            self::$pdo->prepare('DELETE FROM account_challenges WHERE account_id=?')->execute([$row['id']]);
            self::$pdo->prepare('DELETE FROM authentication_sessions WHERE account_id=?')->execute([$row['id']]);
            self::$pdo->prepare('DELETE FROM identity_audit_events WHERE account_id=?')->execute([$row['id']]);
            self::$pdo->prepare('DELETE FROM accounts WHERE id=?')->execute([$row['id']]);
            self::$pdo->prepare('DELETE FROM persons WHERE id=?')->execute([$row['person_id']]);
        }
        self::$pdo->exec("DELETE FROM registration_requests WHERE email_key LIKE 'm2-identity-%@m2-fixture.example'");
        foreach (self::$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(\PDO::FETCH_COLUMN) as $key) {
            if (!in_array($key, $this->oldBuckets, true)) {
                self::$pdo->prepare('DELETE FROM authentication_rate_buckets WHERE bucket_key=?')->execute([$key]);
            }
        }
    }

    private function issue(): array
    {
        $flow = $this->identity->requestRegistration($this->email, self::PASSWORD, 'Fictional Alex', true, '127.0.0.1');
        $messages = $this->delivery->messages;
        return [$flow, $messages[array_key_last($messages)]['code']];
    }

    private function activate(): string
    {
        [$flow, $code] = $this->issue();
        self::assertTrue($this->identity->verifyRegistration($this->email, $code, $flow, '127.0.0.1'));
        $reference = $this->identity->authenticate($this->email, self::PASSWORD, 'my', '127.0.0.1');
        self::assertIsString($reference);
        return $reference;
    }

    public function testStandaloneRegistrationCreatesNoTenantAndHasOneIdentityAcrossHostSessions(): void
    {
        $my = $this->activate();
        $app = $this->identity->authenticate(strtoupper($this->email), self::PASSWORD, 'app', '127.0.0.1');
        self::assertIsString($app);
        $person = $this->identity->accountForSession($my, 'my');
        self::assertSame($person, $this->identity->accountForSession($app, 'app'));
        self::assertNotSame($my, $app);
        self::assertNull($this->identity->accountForSession($my, 'app'));
        self::assertSame(['account_id', 'person_id', 'display_name', 'theme'], array_keys($person));
        self::assertSame(\HorseLane\Identity\ThemePreference::DEFAULT,$person['theme']);
        self::assertSame(0, (int) self::$pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='accounts' AND COLUMN_NAME='organisation_id'")->fetchColumn());
        self::assertNotSame($my, self::$pdo->query('SELECT reference_hash FROM authentication_sessions ORDER BY id LIMIT 1')->fetchColumn());
    }

    public function testSignupNeedsItsOwnFlowAndRejectsReplayAndSupersededChallenges(): void
    {
        [$oldFlow, $oldCode] = $this->issue();
        self::assertFalse($this->identity->verifyRegistration($this->email, $oldCode, str_repeat('a', 64), '127.0.0.1'));
        [$flow, $code] = $this->issue();
        self::assertFalse($this->identity->verifyRegistration($this->email, $oldCode, $oldFlow, '127.0.0.1'));
        self::assertTrue($this->identity->verifyRegistration($this->email, $code, $flow, '127.0.0.1'));
        self::assertFalse($this->identity->verifyRegistration($this->email, $code, $flow, '127.0.0.1'));
        $query = self::$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');
        $query->execute([$this->email]);
        self::assertSame(1, (int) $query->fetchColumn());
    }

    public function testChallengeExpiresAndRevokesOnExactlyFifthWrongCode(): void
    {
        [$flow, $code] = $this->issue();
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            self::assertFalse($this->identity->verifyRegistration($this->email, str_repeat('0', 64), $flow, '127.0.0.1'));
            $query = self::$pdo->prepare('SELECT attempts,state FROM registration_requests WHERE email_key=?');
            $query->execute([$this->email]);
            $record = $query->fetch();
            self::assertSame($attempt, (int) $record['attempts']);
            self::assertSame($attempt === 5 ? 'revoked' : 'issued', $record['state']);
        }
        self::assertFalse($this->identity->verifyRegistration($this->email, $code, $flow, '127.0.0.1'));
        $this->now += 3601;
        [$flow, $code] = $this->issue();
        $this->now += 86400;
        self::assertFalse($this->identity->verifyRegistration($this->email, $code, $flow, '127.0.0.1'));
    }

    public function testLocalLogoutIsSeparateAndGlobalLogoutRevokesBothHostSessions(): void
    {
        $my = $this->activate();
        $app = $this->identity->authenticate($this->email, self::PASSWORD, 'app', '127.0.0.1');
        $this->identity->logout($my, 'my');
        self::assertNull($this->identity->accountForSession($my, 'my'));
        self::assertNotNull($this->identity->accountForSession($app, 'app'));
        $this->identity->logout($app, 'app', true);
        self::assertNull($this->identity->accountForSession($app, 'app'));
        self::assertNull($this->identity->accountForSession($my, 'my'));
    }

    public function testInactivityAndAccountSuspensionInvalidateExistingSessions(): void
    {
        $my = $this->activate();
        $actor = $this->identity->accountForSession($my, 'my');
        $this->now += 3599;
        self::assertNotNull($this->identity->accountForSession($my, 'my'));
        $this->now += 3600;
        self::assertNull($this->identity->accountForSession($my, 'my'));
        $my = $this->identity->authenticate($this->email, self::PASSWORD, 'my', '127.0.0.1');
        self::assertIsString($my);
        self::$pdo->prepare("UPDATE accounts SET status='suspended' WHERE id=?")->execute([$actor['account_id']]);
        self::assertNull($this->identity->accountForSession($my, 'my'));
        self::assertNull($this->identity->authenticate($this->email, self::PASSWORD, 'app', '127.0.0.1'));
    }

    public function testLoginThrottleResetsAfterWindowAndNeverOverwritesActivePassword(): void
    {
        $my = $this->activate();
        $this->identity->requestRegistration($this->email, 'Another synthetic password 2033.', 'Different person', true, '127.0.0.1');
        self::assertCount(1, $this->delivery->messages);
        for ($i = 0; $i < 5; $i++) {
            self::assertNull($this->identity->authenticate($this->email, 'Wrong fictional password.', 'my', '127.0.0.1'));
        }
        self::assertNull($this->identity->authenticate($this->email, self::PASSWORD, 'my', '127.0.0.1'));
        $this->now += 901;
        self::assertIsString($this->identity->authenticate($this->email, self::PASSWORD, 'my', '127.0.0.1'));
        self::assertNotNull($this->identity->accountForSession($my, 'my'));
    }

    public function testSyntheticTransportFailureRollsBackRequestWithoutLoggingSecret(): void
    {
        $this->delivery->fail = true;
        try {
            $this->issue();
            self::fail('Unavailable synthetic transport did not fail closed.');
        } catch (RuntimeException $e) {
            self::assertSame('Identity operation could not complete.', $e->getMessage());
        }
        $query = self::$pdo->prepare('SELECT COUNT(*) FROM registration_requests WHERE email_key=?');
        $query->execute([$this->email]);
        self::assertSame(0, (int) $query->fetchColumn());
        $accounts = self::$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');
        $accounts->execute([$this->email]);
        self::assertSame(0, (int) $accounts->fetchColumn());
    }

    public function testActivityCannotExtendAbsoluteSessionLifetime(): void
    {
        $my = $this->activate();
        $started = $this->now;
        for ($elapsed = 3000; $elapsed < 43200; $elapsed += 3000) {
            $this->now = $started + $elapsed;
            self::assertNotNull($this->identity->accountForSession($my, 'my'));
        }
        $this->now = $started + 43200;
        self::assertNull($this->identity->accountForSession($my, 'my'));
    }

    public function testRecoveryIsSingleUseRevokesAllSessionsAndDoesNotAutologin(): void
    {
        $my=$this->activate();$app=$this->identity->authenticate($this->email,self::PASSWORD,'app','127.0.0.1');
        $this->identity->requestRecovery($this->email,'127.0.0.1');$messages=$this->delivery->messages;$code=$messages[array_key_last($messages)]['code'];
        self::assertFalse($this->identity->resetPassword($this->email,str_repeat('0',64),'A new fictional password 2033.','127.0.0.1'));
        self::assertTrue($this->identity->resetPassword($this->email,$code,'A new fictional password 2033.','127.0.0.1'));
        self::assertFalse($this->identity->resetPassword($this->email,$code,'A new fictional password 2033.','127.0.0.1'));
        self::assertNull($this->identity->accountForSession($my,'my'));self::assertNull($this->identity->accountForSession($app,'app'));
        self::assertNull($this->identity->authenticate($this->email,self::PASSWORD,'my','127.0.0.1'));
        self::assertIsString($this->identity->authenticate($this->email,'A new fictional password 2033.','my','127.0.0.1'));
    }

    public function testVerifiedEmailChangePreservesIdentityAndRevokesOldSessions(): void
    {
        $my=$this->activate();$before=$this->identity->accountForSession($my,'my');$new='m2-identity-'.bin2hex(random_bytes(6)).'@m2-fixture.example';
        self::assertFalse($this->identity->requestEmailChange($my,'my',$new,'Wrong fictional password.','127.0.0.1'));
        self::assertTrue($this->identity->requestEmailChange($my,'my',$new,self::PASSWORD,'127.0.0.1'));
        $code=null;foreach($this->delivery->messages as $message){if($message['purpose']==='email-change'){$code=$message['code'];}}
        self::assertNotNull($code);self::assertTrue($this->identity->confirmEmailChange($my,'my',$code,'127.0.0.1'));
        self::assertNull($this->identity->accountForSession($my,'my'));self::assertNull($this->identity->authenticate($this->email,self::PASSWORD,'my','127.0.0.1'));
        $reference=$this->identity->authenticate($new,self::PASSWORD,'my','127.0.0.1');self::assertIsString($reference);self::assertSame($before,$this->identity->accountForSession($reference,'my'));
    }

    public function testEmailChangeRequiresFreshProofAndRecoveryIsPurposeScopedAndExpires(): void
    {
        $my=$this->activate();$new='m2-identity-'.bin2hex(random_bytes(6)).'@m2-fixture.example';
        self::assertTrue($this->identity->requestEmailChange($my,'my',$new,self::PASSWORD,'127.0.0.1'));
        $code=null;foreach($this->delivery->messages as $message){if($message['purpose']==='email-change'){$code=$message['code'];}}
        self::assertNotNull($code);$this->now+=301;
        self::assertFalse($this->identity->confirmEmailChange($my,'my',$code,'127.0.0.1'));
        self::assertFalse($this->identity->resetPassword($this->email,$code,'Another fictional password 2033.','127.0.0.1'));
        self::assertTrue($this->identity->confirmEmailChange($my,'my',$code,'127.0.0.1',self::PASSWORD));
        $this->identity->requestRecovery($new,'127.0.0.1');$messages=$this->delivery->messages;$recovery=$messages[array_key_last($messages)]['code'];$this->now+=1800;
        self::assertFalse($this->identity->resetPassword($new,$recovery,'Another fictional password 2033.','127.0.0.1'));
    }

    public function testAgeDeclarationAndAdminSurfaceFailClosed(): void
    {
        try {
            $this->identity->requestRegistration($this->email, self::PASSWORD, 'Junior fixture', false, '127.0.0.1');
            self::fail('Independent minor registration accepted.');
        } catch (InvalidArgumentException) {
            self::assertCount(0, $this->delivery->messages);
        }
        $this->expectException(InvalidArgumentException::class);
        $this->identity->authenticate($this->email, self::PASSWORD, 'admin', '127.0.0.1');
    }

    public function testUniqueEmailAndOneAccountPerPersonAreEnforcedByMariaDb(): void
    {
        $my = $this->activate();
        $actor = $this->identity->accountForSession($my, 'my');
        $query = self::$pdo->prepare('INSERT INTO accounts(person_id,login_email,login_email_key,password_hash,status,verified_at,age_declared_at,age_policy_version,created_at) SELECT person_id,login_email,login_email_key,password_hash,status,verified_at,age_declared_at,age_policy_version,created_at FROM accounts WHERE id=?');
        try {
            $query->execute([$actor['account_id']]);
            self::fail('Duplicate identity inserted.');
        } catch (PDOException $e) {
            self::assertSame(1062, (int) $e->errorInfo[1]);
        }
        $privateBytes = json_encode(self::$pdo->query('SELECT event_key,outcome FROM identity_audit_events')->fetchAll());
        self::assertStringNotContainsString($this->email, $privateBytes);
        self::assertStringNotContainsString(self::PASSWORD, $privateBytes);
        self::assertStringNotContainsString($my, $privateBytes);
    }

    public function testConcurrentIndependentProcessesConsumeRegistrationExactlyOnce(): void
    {
        [$flow, $code] = $this->issue();
        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $pipes = [];
                $process = proc_open([PHP_BINARY, '-d', 'xdebug.mode=off', '-d', 'xdebug.log=',
                    dirname(__DIR__) . '/Support/identity-worker.php'],
                    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2));
                self::assertIsResource($process);
                $workers[] = ['process' => $process, 'pipes' => $pipes];
                stream_set_timeout($pipes[1], 20);
                fwrite($pipes[0], json_encode(['email' => $this->email, 'code' => $code, 'flow' => $flow,
                    'now' => $this->now, 'rate_key' => bin2hex($this->rateKey)], JSON_THROW_ON_ERROR) . "\n");
                fflush($pipes[0]);
            }
            foreach ($workers as $worker) { self::assertSame("READY\n", fgets($worker['pipes'][1])); }
            foreach ($workers as $worker) { fwrite($worker['pipes'][0], "GO\n"); fflush($worker['pipes'][0]); }
            $accepted = [];
            foreach ($workers as $worker) {
                $result = json_decode((string) fgets($worker['pipes'][1]), true, 8, JSON_THROW_ON_ERROR);
                self::assertIsBool($result['accepted']);
                $accepted[] = $result['accepted'];
            }
            sort($accepted);
            self::assertSame([false, true], $accepted);
            $count = self::$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');
            $count->execute([$this->email]);
            self::assertSame(1, (int) $count->fetchColumn());
        } finally {
            foreach ($workers as $worker) {
                foreach ($worker['pipes'] as $pipe) { if (is_resource($pipe)) { fclose($pipe); } }
                $status = proc_get_status($worker['process']);
                if ($status['running']) { proc_terminate($worker['process']); }
                proc_close($worker['process']);
            }
        }
    }

    public function testConcurrentVerifiedEmailChangesCannotTakeTheSameLogin(): void
    {
        $one=$this->activate();$firstEmail=$this->email;$this->email='m2-identity-'.bin2hex(random_bytes(6)).'@m2-fixture.example';$two=$this->activate();$candidate='m2-identity-'.bin2hex(random_bytes(6)).'@m2-fixture.example';
        $commands=[];
        foreach([[$one,$firstEmail],[$two,$this->email]] as [$reference,$email]){
            self::assertTrue($this->identity->requestEmailChange($reference,'my',$candidate,self::PASSWORD,'127.0.0.1'));
            $code=null;foreach($this->delivery->messages as $message){if($message['purpose']==='email-change'){$code=$message['code'];}}
            $commands[]=['action'=>'email-confirm','email'=>$email,'reference'=>$reference,'code'=>$code,'now'=>$this->now,'rate_key'=>bin2hex($this->rateKey)];
        }
        $workers=[];$accepted=[];
        try{
            foreach($commands as $command){$pipes=[];$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','xdebug.log=',dirname(__DIR__).'/Support/identity-worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__,2));self::assertIsResource($process);$workers[]=compact('pipes','process');stream_set_timeout($pipes[1],20);fwrite($pipes[0],json_encode($command,JSON_THROW_ON_ERROR)."\n");fflush($pipes[0]);}
            foreach($workers as $worker){self::assertSame("READY\n",fgets($worker['pipes'][1]));}foreach($workers as $worker){fwrite($worker['pipes'][0],"GO\n");fflush($worker['pipes'][0]);}
            foreach($workers as $worker){$result=json_decode((string)fgets($worker['pipes'][1]),true,8,JSON_THROW_ON_ERROR);$accepted[]=$result['accepted'];}sort($accepted);self::assertSame([false,true],$accepted);
            $q=self::$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');$q->execute([$candidate]);self::assertSame(1,(int)$q->fetchColumn());
        }finally{foreach($workers as $worker){foreach($worker['pipes'] as $pipe){if(is_resource($pipe)){fclose($pipe);}}if(proc_get_status($worker['process'])['running']){proc_terminate($worker['process']);}proc_close($worker['process']);}}
    }

    public function testConcurrentIssuanceLeavesOnlyTheNewestBrowserFlowUsable(): void
    {
        $workers=[];$issued=[];
        try{
            for($i=0;$i<2;$i++){$pipes=[];$process=proc_open([PHP_BINARY,'-d','xdebug.mode=off','-d','xdebug.log=',dirname(__DIR__).'/Support/identity-worker.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__,2));self::assertIsResource($process);$workers[]=compact('pipes','process');stream_set_timeout($pipes[1],20);fwrite($pipes[0],json_encode(['action'=>'register-issue','email'=>$this->email,'now'=>$this->now,'rate_key'=>bin2hex($this->rateKey)],JSON_THROW_ON_ERROR)."\n");fflush($pipes[0]);}
            foreach($workers as $worker){self::assertSame("READY\n",fgets($worker['pipes'][1]));}foreach($workers as $worker){fwrite($worker['pipes'][0],"GO\n");fflush($worker['pipes'][0]);}
            foreach($workers as $worker){$issued[]=json_decode((string)fgets($worker['pipes'][1]),true,8,JSON_THROW_ON_ERROR);}
            $accepted=[];foreach($issued as $request){self::assertIsString($request['code']);$accepted[]=$this->identity->verifyRegistration($this->email,$request['code'],$request['flow'],'127.0.0.1');}sort($accepted);self::assertSame([false,true],$accepted);
            $q=self::$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');$q->execute([$this->email]);self::assertSame(1,(int)$q->fetchColumn());
        }finally{foreach($workers as $worker){foreach($worker['pipes'] as $pipe){if(is_resource($pipe)){fclose($pipe);}}if(proc_get_status($worker['process'])['running']){proc_terminate($worker['process']);}proc_close($worker['process']);}}
    }
}

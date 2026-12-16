<?php
declare(strict_types=1);

// Test-only independent PHP/PDO worker. Never loads app/dev/demo/root configuration.
use HorseLane\Database\TestTarget;
use HorseLane\Identity\{IdentityService, SyntheticDelivery};

require dirname(__DIR__, 2) . '/vendor/autoload.php';
try {
    if (PHP_SAPI !== 'cli') { throw new RuntimeException(); }
    $input = fgets(STDIN, 8193);
    $data = json_decode(is_string($input) ? $input : '', true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($data) || !preg_match('/\Am2-identity-[a-f0-9]+@m2-fixture\.example\z/D', $data['email'] ?? '')
        || !preg_match('/\A[a-f0-9]{64}\z/D', $data['rate_key'] ?? '') || !is_int($data['now'] ?? null)) {
        throw new RuntimeException();
    }
    $path = getenv('HORSELANE_TEST_CONFIG');
    if (!is_string($path) || $path === '') { $path = require dirname(__DIR__, 2) . '/config/test.local.php'; }
    $pdo = TestTarget::load($path)->connect('test');
    $fake = new class(($data['action']??'')==='register-issue') implements SyntheticDelivery {
        public array $messages=[];
        public function __construct(private bool $issuance) {}
        public function send(string $purpose, #[\SensitiveParameter] string $email, #[\SensitiveParameter] string $code): void
        { if($this->issuance&&$purpose==='registration'){$this->messages[]=['code'=>$code];return;}if($purpose!=='email-changed'||$code!==''){throw new RuntimeException('Worker cannot issue challenge delivery.');} }
    };
    $identity = new IdentityService($pdo, $fake, hex2bin($data['rate_key']), static fn(): int => $data['now']);
    fwrite(STDOUT, "READY\n"); fflush(STDOUT);
    if (trim((string) fgets(STDIN, 16)) !== 'GO') { throw new RuntimeException(); }
    $result = match($data['action']??'verify'){
        'verify'=>$identity->verifyRegistration($data['email'], $data['code'] ?? null, $data['flow'] ?? null, '127.0.0.1'),
        'email-confirm'=>$identity->confirmEmailChange($data['reference']??'','my',$data['code']??null,'127.0.0.1'),
        'register-issue'=>$identity->requestRegistration($data['email'],'Fictional concurrent registration password 2033.','Fictional concurrent actor',true,'127.0.0.1'),
        default=>throw new RuntimeException(),
    };
    $output=($data['action']??'')==='register-issue'?['flow'=>$result,'code'=>$fake->messages[0]['code']??null]:['accepted'=>$result];
    fwrite(STDOUT, json_encode($output, JSON_THROW_ON_ERROR) . "\n");
} catch (Throwable) {
    fwrite(STDERR, "Synthetic identity worker failed.\n");
    exit(1);
}

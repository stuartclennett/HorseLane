<?php
declare(strict_types=1);

namespace HorseLane\Identity;

use Closure;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

/** Local identity domain service. No HTTP, tenant, admin or real-mail authority. */
final class IdentityService
{
    private readonly Closure $clock;
    private readonly Throttle $throttle;
    private static ?string $dummyHash = null;

    public function __construct(private readonly PDO $pdo, private readonly SyntheticDelivery $delivery,
        #[\SensitiveParameter] string $rateKey, ?Closure $clock = null)
    {
        $this->clock = $clock ?? static fn(): int => time();
        $this->throttle = new Throttle($pdo, $rateKey);
        // Same warm-up on construction regardless of whether an account exists.
        self::$dummyHash ??= Passwords::hash('Synthetic timing passphrase; never an account.');
    }

    /** Opaque flow secret for private native-session state, independent of email existence. */
    public function requestRegistration(#[\SensitiveParameter] mixed $email, #[\SensitiveParameter] mixed $password, mixed $displayName, bool $age16,
        string $source): string
    {
        $address = new LoginEmail($email);
        if (!$age16 || !is_string($displayName) || !mb_check_encoding($displayName, 'UTF-8')
            || mb_strlen(trim($displayName), 'UTF-8') < 1 || mb_strlen($displayName, 'UTF-8') > 120
            || preg_match('/[\x00-\x1f\x7f]/', $displayName)) {
            throw new InvalidArgumentException('Confirm eligibility and enter a display name.');
        }
        $this->source($source);
        Passwords::validate($password);
        $now = ($this->clock)();
        $flow = bin2hex(random_bytes(32));
        // Reserve bounded issuance before expensive hashing; delivery failure does not reset limits.
        $allowed = $this->transaction(function () use ($address, $source, $now): bool {
            if (!$this->throttle->allow('registration-global', 'global', 1000, 3600, $now)
                || !$this->throttle->allow('registration-source', $source, AuthenticationPolicy::SOURCE_ISSUANCE_LIMIT, 3600, $now)
                || !$this->throttle->allow('registration-subject', $address->key, AuthenticationPolicy::SUBJECT_ISSUANCE_LIMIT, 3600, $now)) {
                $this->audit(null, 'registration.request', false, $now);
                return false;
            }
            return true;
        });
        if (!$allowed) {
            return $flow;
        }
        $passwordHash = Passwords::hash($password);
        $this->transaction(function () use ($address, $displayName, $passwordHash, $flow, $now): void {
            $existing = $this->pdo->prepare('SELECT id FROM accounts WHERE login_email_key=?');
            $existing->execute([$address->key]);
            if ($existing->fetchColumn() !== false) {
                $this->audit(null, 'registration.request', false, $now);
                return;
            }
            $code = bin2hex(random_bytes(32));
            $insert = $this->pdo->prepare("INSERT INTO registration_requests(email,email_key,display_name,password_hash,code_hash,flow_hash,expires_at,state,attempts,age_declared_at,created_at) VALUES (?,?,?,?,?,?,?,'issued',0,?,?) ON DUPLICATE KEY UPDATE email=VALUES(email),display_name=VALUES(display_name),password_hash=VALUES(password_hash),code_hash=VALUES(code_hash),flow_hash=VALUES(flow_hash),expires_at=VALUES(expires_at),state='issued',attempts=0,age_declared_at=VALUES(age_declared_at),created_at=VALUES(created_at)");
            $insert->execute([$address->address, $address->key, trim($displayName), $passwordHash, hash('sha256', $code),
                hash('sha256', $flow), $this->date($now + AuthenticationPolicy::VERIFICATION_SECONDS), $this->date($now), $this->date($now)]);
            $this->delivery->send('registration', $address->address, $code);
            $this->audit(null, 'registration.request', true, $now);
        });
        return $flow;
    }

    public function verifyRegistration(mixed $email, #[\SensitiveParameter] mixed $code,
        #[\SensitiveParameter] mixed $flow, string $source): bool
    {
        $address = new LoginEmail($email);
        $this->source($source);
        $now = ($this->clock)();
        return $this->transaction(function () use ($address, $code, $flow, $source, $now): bool {
            if (!$this->throttle->allow('verification-global', 'global', 3000, 3600, $now)
                || !$this->throttle->allow('verification-source', $source, 30, 900, $now)) {
                $this->audit(null, 'registration.verify', false, $now);
                return false;
            }
            $query = $this->pdo->prepare('SELECT * FROM registration_requests WHERE email_key=? FOR UPDATE');
            $query->execute([$address->key]);
            $request = $query->fetch();
            if (!$request || $request['state'] !== 'issued' || $request['expires_at'] <= $this->date($now)
                || (int) $request['attempts'] >= AuthenticationPolicy::CHALLENGE_FAILURE_LIMIT) {
                $this->audit(null, 'registration.verify', false, $now);
                return false;
            }
            // Bind email verification to the password-setting browser, not an unsolicited signup.
            if (!is_string($flow) || !preg_match('/\A[0-9a-f]{64}\z/D', $flow)
                || !hash_equals($request['flow_hash'], hash('sha256', $flow))) {
                $this->audit(null, 'registration.verify', false, $now);
                return false;
            }
            if (!is_string($code) || !preg_match('/\A[0-9a-f]{64}\z/D', $code)
                || !hash_equals($request['code_hash'], hash('sha256', $code))) {
                $failure = $this->pdo->prepare("UPDATE registration_requests SET state=IF(attempts+1>=5,'revoked',state),attempts=attempts+1 WHERE id=?");
                $failure->execute([$request['id']]);
                $this->audit(null, 'registration.verify', false, $now);
                return false;
            }
            $existing = $this->pdo->prepare('SELECT id FROM accounts WHERE login_email_key=?');
            $existing->execute([$address->key]);
            if ($existing->fetchColumn() !== false) {
                $this->pdo->prepare("UPDATE registration_requests SET state='revoked' WHERE id=?")->execute([$request['id']]);
                $this->audit(null, 'registration.verify', false, $now);
                return false;
            }
            $this->pdo->prepare('INSERT INTO persons(public_id,display_name,created_at) VALUES (?,?,?)')
                ->execute([bin2hex(random_bytes(16)), $request['display_name'], $this->date($now)]);
            $personId = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare("INSERT INTO accounts(person_id,login_email,login_email_key,password_hash,status,verified_at,age_declared_at,age_policy_version,created_at) VALUES (?,?,?,?,'active',?,?,?,?)")
                ->execute([$personId, $request['email'], $request['email_key'], $request['password_hash'], $this->date($now),
                    $request['age_declared_at'], 'independent-16-v1', $this->date($now)]);
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->prepare("UPDATE registration_requests SET state='consumed' WHERE id=?")->execute([$request['id']]);
            $this->audit($id, 'registration.verify', true, $now);
            return true;
        });
    }

    /** Returned secret belongs in a private native host session, never URL/log/HTML. */
    public function authenticate(mixed $email, #[\SensitiveParameter] mixed $password, string $surface, string $source): ?string
    {
        $this->surface($surface);
        $this->source($source);
        $address = new LoginEmail($email);
        $now = ($this->clock)();
        return $this->transaction(function () use ($address, $password, $surface, $source, $now): ?string {
            if (!$this->throttle->allow('login-global', 'global', 3000, 3600, $now)
                || !$this->throttle->allow('login-source', $source, AuthenticationPolicy::SOURCE_FAILURE_LIMIT, 900, $now, false)
                || !$this->throttle->allow('login-subject', $address->key, AuthenticationPolicy::LOGIN_FAILURE_LIMIT, 900, $now, false)) {
                $this->audit(null, 'login', false, $now);
                return null;
            }
            $query = $this->pdo->prepare('SELECT * FROM accounts WHERE login_email_key=? FOR UPDATE');
            $query->execute([$address->key]);
            $account = $query->fetch();
            $valid = Passwords::verify($password, $account ? $account['password_hash'] : self::$dummyHash);
            if (!$account || !$valid || $account['status'] !== 'active' || $account['verified_at'] === null) {
                $this->throttle->allow('login-source', $source, AuthenticationPolicy::SOURCE_FAILURE_LIMIT, 900, $now);
                $this->throttle->allow('login-subject', $address->key, AuthenticationPolicy::LOGIN_FAILURE_LIMIT, 900, $now);
                $this->audit(null, 'login', false, $now);
                return null;
            }
            if (Passwords::needsRehash($account['password_hash'])) {
                $this->pdo->prepare('UPDATE accounts SET password_hash=? WHERE id=?')
                    ->execute([Passwords::hash($password), $account['id']]);
            }
            $reference = bin2hex(random_bytes(32));
            $this->pdo->prepare('INSERT INTO authentication_sessions(account_id,reference_hash,surface,auth_version,created_at,last_seen_at,authenticated_at) VALUES (?,?,?,?,?,?,?)')
                ->execute([$account['id'], hash('sha256', $reference), $surface, $account['auth_version'], $this->date($now), $this->date($now), $this->date($now)]);
            $this->audit((int) $account['id'], 'login', true, $now);
            return $reference;
        });
    }

    /** No private data beyond self identity; no tenant/role is manufactured. */
    public function accountForSession(#[\SensitiveParameter] string $reference, string $surface): ?array
    {
        $this->surface($surface);
        if (!preg_match('/\A[0-9a-f]{64}\z/D', $reference)) {
            return null;
        }
        return $this->transaction(function () use ($reference, $surface): ?array {
            $session = $this->lockSession($reference, $surface);
            if ($session === null) {
                return null;
            }
            $now = ($this->clock)();
            $this->pdo->prepare('UPDATE authentication_sessions SET last_seen_at=? WHERE id=?')
                ->execute([$this->date($now), $session['session_id']]);
            return ['account_id' => (int) $session['account_id'], 'person_id' => (int) $session['person_id'],
                'display_name' => $session['display_name']];
        });
    }

    public function logout(#[\SensitiveParameter] string $reference, string $surface, bool $everywhere = false): void
    {
        $this->surface($surface);
        $this->transaction(function () use ($reference, $surface, $everywhere): void {
            $session = $this->lockSession($reference, $surface);
            if ($session === null) {
                return;
            }
            $id = (int) $session['account_id'];
            $now = ($this->clock)();
            if ($everywhere) {
                $this->pdo->prepare('UPDATE accounts SET auth_version=auth_version+1 WHERE id=?')->execute([$id]);
                $this->pdo->prepare('UPDATE authentication_sessions SET revoked_at=? WHERE account_id=? AND revoked_at IS NULL')
                    ->execute([$this->date($now), $id]);
            } else {
                $this->pdo->prepare('UPDATE authentication_sessions SET revoked_at=? WHERE id=?')
                    ->execute([$this->date($now), $session['session_id']]);
            }
            $this->audit($id, $everywhere ? 'logout.everywhere' : 'logout', true, $now);
        });
    }

    private function lockSession(#[\SensitiveParameter] string $reference, string $surface): ?array
    {
        $digest = hash('sha256', $reference);
        // Discover without trusting the result; lock account before session in all writers.
        $lookup = $this->pdo->prepare('SELECT account_id FROM authentication_sessions WHERE reference_hash=? AND surface=?');
        $lookup->execute([$digest, $surface]);
        $accountId = $lookup->fetchColumn();
        if ($accountId === false) {
            return null;
        }
        $account = $this->pdo->prepare('SELECT a.*,p.display_name FROM accounts a JOIN persons p ON p.id=a.person_id WHERE a.id=? FOR UPDATE');
        $account->execute([$accountId]);
        $actor = $account->fetch();
        $query = $this->pdo->prepare('SELECT * FROM authentication_sessions WHERE reference_hash=? AND surface=? AND account_id=? FOR UPDATE');
        $query->execute([$digest, $surface, $accountId]);
        $session = $query->fetch();
        $now = ($this->clock)();
        if (!$actor || !$session || $actor['status'] !== 'active' || $actor['verified_at'] === null
            || $session['revoked_at'] !== null || (int) $actor['auth_version'] !== (int) $session['auth_version']
            || !AuthenticationPolicy::sessionValid($this->instant($session['created_at']), $this->instant($session['last_seen_at']), $now)) {
            return null;
        }
        return ['account_id' => (int) $accountId, 'person_id' => (int) $actor['person_id'],
            'display_name' => $actor['display_name'], 'session_id' => (int) $session['id']];
    }

    private function audit(?int $accountId, string $event, bool $success, int $now): void
    {
        if (!in_array($event, ['registration.request', 'registration.verify', 'login', 'logout', 'logout.everywhere'], true)) {
            throw new RuntimeException('Unknown identity audit event.');
        }
        $this->pdo->prepare('INSERT INTO identity_audit_events(account_id,event_key,outcome,created_at) VALUES (?,?,?,?)')
            ->execute([$accountId, $event, $success ? 'success' : 'denied', $this->date($now)]);
    }

    private function transaction(Closure $operation): mixed
    {
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Identity requires its own transaction boundary.');
        }
        $this->pdo->beginTransaction();
        try {
            $result = $operation();
            $this->pdo->commit();
            return $result;
        } catch (Throwable) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // No driver details, input, exception message or delivery secret escapes.
            throw new RuntimeException('Identity operation could not complete.');
        }
    }

    private function source(string $source): void
    {
        if (filter_var($source, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException('A verified peer address is required.');
        }
    }

    private function surface(string $surface): void
    {
        if (!in_array($surface, ['my', 'app'], true)) {
            throw new InvalidArgumentException('This surface has no identity authority.');
        }
    }

    private function date(int $timestamp): string { return gmdate('Y-m-d H:i:s', $timestamp) . '.000000'; }
    private function instant(string $date): int { return (int) (new \DateTimeImmutable($date, new \DateTimeZone('UTC')))->format('U'); }
}

<?php
declare(strict_types=1);

namespace HorseLane\Identity;

/** Approved my./app. policy; deliberately supplies no privileged admin access. */
final class AuthenticationPolicy
{
    public const int IDLE_SECONDS = 3600;
    public const int ABSOLUTE_SECONDS = 43200;
    public const int RECENT_SECONDS = 300;
    public const int VERIFICATION_SECONDS = 86400;
    public const int RECOVERY_SECONDS = 1800;
    public const int INVITATION_SECONDS = 259200;
    public const int LOGIN_FAILURE_LIMIT = 5;
    public const int SOURCE_FAILURE_LIMIT = 30;
    public const int LOGIN_WINDOW_SECONDS = 900;
    public const int SUBJECT_ISSUANCE_LIMIT = 3;
    public const int SOURCE_ISSUANCE_LIMIT = 20;
    public const int ISSUANCE_WINDOW_SECONDS = 3600;
    public const int CHALLENGE_FAILURE_LIMIT = 5;

    /** Timestamps come from server state, not cookie claims or request input. */
    public static function sessionValid(int $createdAt, int $lastSeenAt, int $now): bool
    {
        return $createdAt >= 0 && $createdAt <= $lastSeenAt && $lastSeenAt <= $now
            && $now - $lastSeenAt < self::IDLE_SECONDS
            && $now - $createdAt < self::ABSOLUTE_SECONDS;
    }

    public static function recentlyAuthenticated(?int $authenticatedAt, int $now): bool
    {
        return $authenticatedAt !== null && $authenticatedAt >= 0 && $authenticatedAt <= $now
            && $now - $authenticatedAt < self::RECENT_SECONDS;
    }
}

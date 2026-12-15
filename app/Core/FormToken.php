<?php
declare(strict_types=1);

namespace App\Core;

final class FormToken
{
    private const SESSION_KEY = '_submission_tokens';
    private const LIFETIME = 3600;

    public static function issue(string $scope): string
    {
        $tokens = Session::get(self::SESSION_KEY, []);
        $tokens = is_array($tokens) ? $tokens : [];
        $now = time();

        foreach ($tokens as $tokenScope => $scopeTokens) {
            if (!is_array($scopeTokens)) {
                unset($tokens[$tokenScope]);
                continue;
            }
            $tokens[$tokenScope] = array_filter(
                $scopeTokens,
                static fn(mixed $expiresAt): bool => is_int($expiresAt) && $expiresAt >= $now
            );
            if (!$tokens[$tokenScope]) {
                unset($tokens[$tokenScope]);
            }
        }

        $token = bin2hex(random_bytes(32));
        $tokens[$scope][$token] = $now + self::LIFETIME;
        Session::set(self::SESSION_KEY, $tokens);
        return $token;
    }

    public static function consume(string $scope, mixed $token): bool
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
            return false;
        }

        $tokens = Session::get(self::SESSION_KEY, []);
        if (!is_array($tokens)) {
            return false;
        }

        $expiresAt = $tokens[$scope][$token] ?? null;
        unset($tokens[$scope][$token]);
        if (empty($tokens[$scope])) {
            unset($tokens[$scope]);
        }
        Session::set(self::SESSION_KEY, $tokens);

        return is_int($expiresAt) && $expiresAt >= time();
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/** Autentikasi petugas. */
final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;
    private static bool $checked = false;
    private static bool $validSession = false;

    public static function attempt(string $username, string $password): bool
    {
        if (self::isLocked()) {
            return false;
        }
        $users = new User();
        $user  = $users->findByLogin($username);

        if ($user && ($user['status'] ?? 'aktif') === 'aktif' && password_verify($password, $user['password'])) {
            Session::regenerate();
            Session::set('auth_user', [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'] ?? null,
                'username' => $user['username'],
                'role' => $user['role'],
            ]);
            Session::forget('_attempts');
            Session::forget('_locked_until');
            $users->touchLogin((int) $user['id']);
            return true;
        }

        $n = (int) Session::get('_attempts', 0) + 1;
        Session::set('_attempts', $n);
        if ($n >= self::MAX_ATTEMPTS) {
            Session::set('_locked_until', time() + self::LOCK_SECONDS);
            Session::set('_attempts', 0);
        }
        return false;
    }

    public static function isLocked(): bool
    {
        return (int) Session::get('_locked_until', 0) > time();
    }

    public static function lockRemaining(): int
    {
        return max(0, (int) Session::get('_locked_until', 0) - time());
    }

    public static function check(): bool
    {
        if (self::$checked) {
            return self::$validSession;
        }
        self::$checked = true;
        $sessionUser = Session::get('auth_user');
        if (!is_array($sessionUser) || empty($sessionUser['id'])) {
            return false;
        }

        $user = (new User())->find((int) $sessionUser['id']);
        if (!$user || ($user['status'] ?? 'aktif') !== 'aktif') {
            self::logout();
            Session::start();
            return false;
        }

        Session::set('auth_user', [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'] ?? null,
            'username' => $user['username'],
            'role' => $user['role'],
        ]);
        return self::$validSession = true;
    }

    public static function user(): ?array
    {
        return Session::get('auth_user');
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function isAdmin(): bool
    {
        self::check();
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$checked = true;
        self::$validSession = false;
    }
}

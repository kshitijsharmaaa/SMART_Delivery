<?php

namespace App\Core;

use App\Models\User;

class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        // Hardcoded admin credentials check
        $adminEmail    = config('admin_email');
        $adminPassword = config('admin_password');

        if ($adminEmail && $adminPassword && $email === $adminEmail && $password === $adminPassword) {
            // Ensure an admin user row exists in the database (create if missing)
            $adminUser = User::findByEmail($adminEmail);
            if (!$adminUser) {
                User::create([
                    'name'     => 'Administrator',
                    'email'    => $adminEmail,
                    'phone'    => '0000000000',
                    'password' => $adminPassword,
                    'role'     => 'admin',
                ]);
                $adminUser = User::findByEmail($adminEmail);
            }
            // Force role to admin regardless of what is stored
            $adminUser['role'] = 'admin';
            self::login($adminUser);
            return true;
        }

        $user = User::findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Prevent any DB-stored user from logging in as admin
        // (admin can only login via the hardcoded credentials above)
        if ($user['role'] === 'admin') {
            return false;
        }

        self::login($user);
        return true;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    }

    public static function user(): ?array
    {
        return current_user();
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function hasRole(string|array $roles): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }

        $roles = is_array($roles) ? $roles : [$roles];
        return in_array($user['role'], $roles, true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            \App\Core\Flash::set('error', 'Please log in to continue.');
            redirect(route_url('login'));
        }
    }

    public static function requireRole(string|array $roles): void
    {
        self::requireLogin();

        if (!self::hasRole($roles)) {
            \App\Core\Flash::set('error', 'You do not have permission to access that page.');
            redirect(route_url('dashboard'));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\RepositoryFactory;

final class Auth
{
    public static function user(): ?array
    {
        $userId = $_SESSION['auth_user_id'] ?? null;
        if (!is_string($userId) || $userId === '') {
            return null;
        }
        return RepositoryFactory::users()->findById($userId);
    }

    public static function id(): ?string
    {
        $u = self::user();
        return $u ? (string) $u['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        return $u !== null && ($u['role'] ?? 'learner') === 'admin';
    }

    public static function loginById(string $userId): bool
    {
        $u = RepositoryFactory::users()->findById($userId);
        if ($u === null) {
            return false;
        }
        $_SESSION['auth_user_id'] = $u['id'];
        return true;
    }

    public static function attempt(string $email, string $password): ?array
    {
        $user = RepositoryFactory::users()->findByEmail(strtolower(trim($email)));
        if ($user === null) {
            return null;
        }
        $stored = (string) ($user['password'] ?? '');
        $valid = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon')
            ? password_verify($password, $stored)
            : hash_equals($stored, $password);

        if (!$valid) {
            return null;
        }
        $_SESSION['auth_user_id'] = $user['id'];
        return $user;
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_user_id']);
    }

    public static function switchRole(string $targetRole): void
    {
        $targetRole = $targetRole === 'admin' ? 'admin' : 'learner';
        $user = self::user();
        if ($user === null) {
            // Đăng nhập nhanh vào tài khoản seed tương ứng
            $seedId = $targetRole === 'admin' ? 'u-admin-001' : 'u-learner-001';
            self::loginById($seedId);
            return;
        }
        RepositoryFactory::users()->update($user['id'], ['role' => $targetRole]);
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if ($user === null) {
            Response::redirect('/login', 'info', 'Vui lòng đăng nhập để tiếp tục học.');
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireAuth();
        if (($user['role'] ?? 'learner') !== 'admin') {
            Response::redirect('/learn', 'error', 'Bạn cần chuyển sang vai trò Quản trị viên để truy cập trang quản trị.');
        }
        return $user;
    }
}

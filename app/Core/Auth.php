<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\RepositoryFactory;
use App\Repositories\Supabase\SupabaseUserRepository;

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
        self::regenerateSession();
        $_SESSION['auth_user_id'] = $u['id'];
        return true;
    }

    public static function attempt(string $email, string $password): ?array
    {
        $normalizedEmail = strtolower(trim($email));
        if ($normalizedEmail === '' || $password === '') {
            return null;
        }

        // Xác thực qua Supabase Auth (lấy JWT cho RLS khi chạy bằng Publishable Key)
        if (RepositoryFactory::useSupabaseRest()) {
            $sbSession = SupabaseAuth::signInWithPassword($normalizedEmail, $password);
            if ($sbSession !== null) {
                Cache::sessionFlush();
                SupabaseUserRepository::clearCache();
                $authUid = (string) ($sbSession['user']['id'] ?? '');
                $displayName = (string) ($sbSession['user']['user_metadata']['full_name']
                    ?? $sbSession['user']['user_metadata']['name']
                    ?? explode('@', $normalizedEmail)[0]);
                $profile = self::resolveOrCreateProfile($authUid, $normalizedEmail, $displayName);
                if ($profile !== null) {
                    self::regenerateSession();
                    $_SESSION['auth_user_id'] = $profile['id'];
                    Cache::sessionSet('user.' . $profile['id'], $profile, 300);
                    return $profile;
                }
            }
            if (SupabaseClient::keyMode() === 'publishable') {
                return null;
            }
        }

        $user = RepositoryFactory::users()->findByEmail($normalizedEmail);
        if ($user === null) {
            return null;
        }
        $stored = (string) ($user['password'] ?? '');
        if ($stored === '') {
            return null;
        }
        $valid = str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon')
            ? password_verify($password, $stored)
            : false;

        if (!$valid) {
            return null;
        }
        self::regenerateSession();
        $_SESSION['auth_user_id'] = $user['id'];
        return $user;
    }

    /**
     * Hoàn tất đăng nhập OAuth (Google / Supabase PKCE): xóa cache cũ, tạo/ánh xạ hồ sơ public.users, chống Session Fixation.
     * @return array{ok: bool, is_new: bool, user: ?array, error: string}
     */
    public static function completeOAuthLogin(string $authUid, string $email, string $name): array
    {
        $normalizedEmail = strtolower(trim($email));
        if ($normalizedEmail === '') {
            return ['ok' => false, 'is_new' => false, 'user' => null, 'error' => 'Tài khoản Google không cung cấp địa chỉ email.'];
        }

        Cache::sessionFlush();
        SupabaseUserRepository::clearCache();

        $repo = RepositoryFactory::users();
        $existing = null;
        if ($authUid !== '' && $repo instanceof SupabaseUserRepository) {
            $existing = $repo->findByAuthUid($authUid);
        }
        if ($existing === null) {
            $existing = $repo->findByEmail($normalizedEmail);
        }

        $isNew = ($existing === null);
        $profile = self::resolveOrCreateProfile($authUid, $normalizedEmail, $name);
        if ($profile === null) {
            return [
                'ok' => false,
                'is_new' => $isNew,
                'user' => null,
                'error' => 'Không thể khởi tạo hồ sơ học viên trên cơ sở dữ liệu (vui lòng kiểm tra chính sách RLS bảng users).',
            ];
        }

        self::regenerateSession();
        $_SESSION['auth_user_id'] = (string) $profile['id'];
        Cache::sessionSet('user.' . $profile['id'], $profile, 300);
        return ['ok' => true, 'is_new' => $isNew, 'user' => $profile, 'error' => ''];
    }

    private static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function logout(): void
    {
        if (RepositoryFactory::useSupabaseRest()) {
            SupabaseAuth::signOut();
            SupabaseUserRepository::clearCache();
        }
        Cache::sessionFlush();
        unset($_SESSION['auth_user_id']);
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
            Response::redirect('/learn', 'error', 'Bạn không có quyền truy cập khu vực Quản trị.');
        }
        return $user;
    }

    /**
     * Tự động ánh xạ hoặc khởi tạo hồ sơ public.users cho tài khoản vừa đăng nhập Supabase Auth.
     */
    public static function resolveOrCreateProfile(string $authUid, string $email, string $name): ?array
    {
        $repo = RepositoryFactory::users();
        $profile = null;

        if ($authUid !== '' && $repo instanceof SupabaseUserRepository) {
            $profile = $repo->findByAuthUid($authUid);
        }
        if ($profile === null && $email !== '') {
            $profile = $repo->findByEmail($email);
        }
        if ($profile !== null) {
            return $profile;
        }

        try {
            $created = $repo->create([
                'id' => id_generate('u'),
                'auth_uid' => $authUid !== '' ? $authUid : null,
                'name' => $name !== '' ? $name : 'Học viên HanPlay',
                'email' => $email,
                'password' => '',
                'role' => 'learner',
                'cefr_level' => 'TOPIK 1',
                'cefr_score' => 0,
                'xp_total' => 0,
                'weekly_xp' => 0,
                'streak_days' => 1,
                'streak_freezes' => 1,
                'perfect_weeks' => 0,
                'daily_goal_minutes' => 15,
                'daily_goal_srs' => 10,
                'avatar_suit_id' => 'starter-owl',
                'unlocked_suits' => ['starter-owl'],
                'league_opt_in' => true,
                'free_unlock_mode' => false,
                'placement_completed' => false,
                'xp_boost_until' => null,
                'streak_history' => [today_date()],
                'daily_quests' => app_config('default_daily_quests', []),
                'skills' => app_config('default_skills', []),
                'created_at' => now_iso(),
            ]);

            $firstLessons = RepositoryFactory::curriculum()->allLessons();
            if (!empty($firstLessons[0]['id'])) {
                RepositoryFactory::learning()->upsertLessonProgress($created['id'], (string) $firstLessons[0]['id'], ['status' => 'unlocked']);
            }
            return $created;
        } catch (\Throwable) {
            return null;
        }
    }
}

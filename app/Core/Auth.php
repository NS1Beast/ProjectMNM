<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\RepositoryFactory;
use App\Repositories\Supabase\SupabaseUserRepository;

final class Auth
{
    /** @var array<string, array{email: string, password: string}> */
    private const DEMO_AUTH_MAP = [
        'u-learner-001' => ['email' => 'learner@engplay.local', 'password' => '123456'],
        'u-admin-001' => ['email' => 'admin@engplay.local', 'password' => '123456'],
    ];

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
        // Nếu đang dùng Supabase Publishable Key + RLS, đăng nhập tài khoản mẫu qua Supabase Auth để lấy JWT hợp lệ
        if (RepositoryFactory::useSupabaseRest() && isset(self::DEMO_AUTH_MAP[$userId])) {
            $demo = self::DEMO_AUTH_MAP[$userId];
            $sbSession = SupabaseAuth::signInWithPassword($demo['email'], $demo['password']);
            if ($sbSession !== null) {
                SupabaseUserRepository::clearCache();
                $u = RepositoryFactory::users()->findById($userId);
                if ($u !== null) {
                    $_SESSION['auth_user_id'] = $u['id'];
                    return true;
                }
            }
        }

        $u = RepositoryFactory::users()->findById($userId);
        if ($u === null) {
            return false;
        }
        $_SESSION['auth_user_id'] = $u['id'];
        return true;
    }

    public static function attempt(string $email, string $password): ?array
    {
        $normalizedEmail = strtolower(trim($email));

        // Ưu tiên xác thực qua Supabase Auth (lấy JWT cho RLS khi chạy bằng Publishable Key)
        if (RepositoryFactory::useSupabaseRest()) {
            $sbSession = SupabaseAuth::signInWithPassword($normalizedEmail, $password);
            if ($sbSession !== null) {
                SupabaseUserRepository::clearCache();
                $authUid = (string) ($sbSession['user']['id'] ?? '');
                $displayName = (string) ($sbSession['user']['user_metadata']['name'] ?? explode('@', $normalizedEmail)[0]);
                $profile = self::resolveOrCreateProfile($authUid, $normalizedEmail, $displayName);
                if ($profile !== null) {
                    $_SESSION['auth_user_id'] = $profile['id'];
                    return $profile;
                }
            }
            // Nếu chỉ có Publishable Key (không có Secret Key) mà Supabase Auth từ chối -> sai thông tin đăng nhập
            if (SupabaseClient::keyMode() === 'publishable') {
                return null;
            }
        }

        $user = RepositoryFactory::users()->findByEmail($normalizedEmail);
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
        if (RepositoryFactory::useSupabaseRest()) {
            SupabaseAuth::signOut();
            SupabaseUserRepository::clearCache();
        }
        unset($_SESSION['auth_user_id']);
    }

    public static function switchRole(string $targetRole): void
    {
        $targetRole = $targetRole === 'admin' ? 'admin' : 'learner';

        // Ở chế độ Publishable Key + RLS, học viên không thể tự sửa cột role thành admin (bảo mật đúng chuẩn)
        // -> chuyển trực tiếp giữa 2 phiên Supabase Auth mẫu (learner <-> admin)
        if (RepositoryFactory::useSupabaseRest() && SupabaseClient::keyMode() === 'publishable') {
            $seedId = $targetRole === 'admin' ? 'u-admin-001' : 'u-learner-001';
            self::loginById($seedId);
            return;
        }

        $user = self::user();
        if ($user === null) {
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
            Response::redirect('/learn', 'error', 'Bạn cần chuyển sang vai trò Quản trị viên để truy cập khu vực này.');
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
                'name' => $name !== '' ? $name : 'Học viên EngPlay',
                'email' => $email,
                'password' => '',
                'role' => 'learner',
                'cefr_level' => 'A1',
                'cefr_score' => 15,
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
                'daily_quests' => [
                    ['id' => 'dq-1', 'title' => 'Học tập chủ động 15 phút', 'metric' => 'study_minutes', 'current' => 0, 'target' => 15, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
                    ['id' => 'dq-2', 'title' => 'Ôn tập 5 thẻ ghi nhớ SRS', 'metric' => 'srs_reviews', 'current' => 0, 'target' => 5, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
                    ['id' => 'dq-3', 'title' => 'Hoàn thành 1 bài học ≥ 80% chính xác', 'metric' => 'accuracy_sessions', 'current' => 0, 'target' => 1, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
                ],
                'skills' => ['vocabulary' => 30, 'grammar' => 30, 'listening' => 30, 'reading' => 30, 'pronunciation' => 30],
                'created_at' => now_iso(),
            ]);
            RepositoryFactory::learning()->upsertLessonProgress($created['id'], 'les-01', ['status' => 'unlocked']);
            return $created;
        } catch (\Throwable) {
            return null;
        }
    }
}

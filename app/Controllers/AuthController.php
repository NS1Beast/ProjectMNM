<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionStore;
use App\Repositories\RepositoryFactory;
use App\Services\GamificationService;

final class AuthController
{
    public function landing(Request $request, array $params): void
    {
        if (Auth::check() && !$request->query('landing')) {
            Response::redirect('/learn');
        }
        Response::view('auth/landing', [
            'pageTitle' => 'Học tiếng Anh đa kỹ năng & Từ vựng mọi ngôn ngữ',
            'currentPath' => '/',
        ], 'guest');
    }

    public function showLogin(Request $request, array $params): void
    {
        if (Auth::check()) {
            Response::redirect('/learn');
        }
        Response::view('auth/login', [
            'pageTitle' => 'Đăng nhập',
            'currentPath' => '/login',
        ], 'guest');
    }

    public function login(Request $request, array $params): void
    {
        $demoUserId = trim((string) $request->input('demo_user_id', ''));
        if ($demoUserId !== '') {
            if (Auth::loginById($demoUserId)) {
                Response::redirect('/learn', 'success', 'Chào mừng trở lại EngPlay!');
            }
            if (RepositoryFactory::useSupabaseRest() && \App\Core\SupabaseClient::keyMode() === 'publishable') {
                Response::redirect('/login', 'error', 'Không đọc được hồ sơ qua Publishable Key. Vui lòng chạy file database/rls_policies.sql 1 lần trong Supabase SQL Editor.');
            }
        }

        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $user = Auth::attempt($email, $password);
        if ($user === null) {
            Response::redirect('/login', 'error', 'Email hoặc mật khẩu chưa đúng. Bạn có thể dùng nút đăng nhập nhanh bên dưới.');
        }
        Response::redirect('/learn', 'success', 'Đăng nhập thành công! Chúc bạn học vui vẻ.');
    }

    public function showRegister(Request $request, array $params): void
    {
        if (Auth::check()) {
            Response::redirect('/learn');
        }
        Response::view('auth/register', [
            'pageTitle' => 'Đăng ký tài khoản',
            'currentPath' => '/register',
        ], 'guest');
    }

    public function register(Request $request, array $params): void
    {
        $name = trim((string) $request->input('name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            Response::redirect('/register', 'error', 'Vui lòng nhập họ tên, email hợp lệ và mật khẩu từ 6 ký tự.');
        }

        // Đăng ký qua Supabase Auth khi kết nối Supabase Cloud (hỗ trợ cả Publishable Key + RLS)
        if (RepositoryFactory::useSupabaseRest()) {
            $signup = \App\Core\SupabaseAuth::signUp($email, $password, $name);
            if (!$signup['ok']) {
                Response::redirect('/register', 'error', 'Đăng ký thất bại: ' . $signup['error']);
            }
            if ($signup['needs_confirm']) {
                Response::redirect('/login', 'info', 'Đăng ký thành công! Vui lòng mở email để xác nhận tài khoản trước khi đăng nhập (hoặc tắt Confirm Email trong Supabase Auth).');
            }
            $profile = Auth::resolveOrCreateProfile($signup['auth_uid'], $email, $name);
            if ($profile !== null) {
                $_SESSION['auth_user_id'] = $profile['id'];
                Response::redirect('/placement', 'success', 'Tạo tài khoản thành công! Hãy làm nhanh bài kiểm tra đầu vào để mở lộ trình phù hợp.');
            }
            Response::redirect('/login', 'error', 'Tài khoản đã tạo nhưng chưa thể khởi tạo hồ sơ (hãy chắc chắn đã chạy database/rls_policies.sql trên Supabase).');
        }

        $repo = RepositoryFactory::users();
        if ($repo->findByEmail($email) !== null) {
            Response::redirect('/register', 'error', 'Email này đã tồn tại.');
        }

        $newUser = $repo->create([
            'id' => id_generate('u'),
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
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

        // Mở bài học đầu tiên cho người dùng mới
        RepositoryFactory::learning()->upsertLessonProgress($newUser['id'], 'les-01', ['status' => 'unlocked']);
        Auth::loginById($newUser['id']);
        Response::redirect('/placement', 'success', 'Tạo tài khoản thành công! Hãy làm nhanh bài kiểm tra đầu vào để mở lộ trình phù hợp.');
    }

    public function logout(Request $request, array $params): void
    {
        Auth::logout();
        Response::redirect('/?landing=1', 'info', 'Bạn đã đăng xuất.');
    }

    public function switchRole(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $nextRole = ($user['role'] ?? 'learner') === 'admin' ? 'learner' : 'admin';
        Auth::switchRole($nextRole);
        $redirect = (string) $request->input('redirect', '/learn');
        if ($nextRole === 'admin' && !str_starts_with($redirect, '/admin')) {
            $redirect = '/admin';
        } elseif ($nextRole === 'learner' && str_starts_with($redirect, '/admin')) {
            $redirect = '/learn';
        }
        Response::redirect($redirect, 'success', $nextRole === 'admin'
            ? 'Đã chuyển sang vai trò Quản trị viên.'
            : 'Đã chuyển sang vai trò Học viên.');
    }

    public function resetData(Request $request, array $params): void
    {
        SessionStore::reset(true);
        $redirect = (string) $request->input('redirect', '/learn');
        if (RepositoryFactory::isCloudDriver()) {
            Response::redirect($redirect, 'info', 'Đang kết nối ' . RepositoryFactory::driverLabel() . ': dữ liệu trên đám mây được giữ an toàn (chỉ làm mới bộ nhớ phiên cục bộ).');
        }
        Response::redirect($redirect, 'success', 'Đã khôi phục toàn bộ dữ liệu mẫu ban đầu!');
    }

    public function claimQuest(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $questId = trim((string) $request->input('quest_id', ''));
        $redirect = (string) $request->input('redirect', '/learn');
        $service = new GamificationService();
        if ($service->claimQuestBoost($user['id'], $questId)) {
            Response::redirect($redirect, 'success', 'Đã nhận thưởng +25 XP và kích hoạt Nhân đôi XP trong 15 phút!');
        }
        Response::redirect($redirect, 'info', 'Nhiệm vụ chưa hoàn thành hoặc đã được nhận thưởng.');
    }
}

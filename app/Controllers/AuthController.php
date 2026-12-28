<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\SupabaseAuth;
use App\Repositories\RepositoryFactory;
use App\Services\GamificationService;
use App\Services\GoogleOAuthService;
use RuntimeException;

final class AuthController
{
    public function landing(Request $request, array $params): void
    {
        if (Auth::check() && !$request->query('landing')) {
            Response::redirect('/learn');
        }
        Response::view('auth/landing', [
            'pageTitle' => 'Học tiếng Hàn đa kỹ năng & Từ vựng mọi ngôn ngữ',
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
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $user = Auth::attempt($email, $password);
        if ($user === null) {
            Response::redirect('/login', 'error', 'Email hoặc mật khẩu chưa đúng. Vui lòng kiểm tra lại.');
        }
        Response::redirect('/learn', 'success', 'Đăng nhập thành công! Chúc bạn học vui vẻ.');
    }

    public function googleLogin(Request $request, array $params): void
    {
        $service = new GoogleOAuthService();
        if (!$service->isEnabled()) {
            Response::redirect('/login', 'error', 'Google OAuth chưa được cấu hình.');
        }

        $state = bin2hex(random_bytes(24));
        $_SESSION['_google_oauth_state'] = [
            'value' => $state,
            'expires_at' => time() + 600,
        ];

        try {
            Response::redirect($service->authorizationUrl($state));
        } catch (RuntimeException) {
            unset($_SESSION['_google_oauth_state']);
            Response::redirect('/login', 'error', 'Google OAuth chưa được cấu hình đầy đủ.');
        }
    }

    public function googleCallback(Request $request, array $params): void
    {
        $oauthError = trim((string) $request->query('error', ''));
        if ($oauthError !== '') {
            unset($_SESSION['_google_oauth_state']);
            Response::redirect('/login', 'error', 'Google OAuth đã bị huỷ hoặc không được cấp quyền.');
        }

        $state = (string) $request->query('state', '');
        $savedState = $_SESSION['_google_oauth_state'] ?? null;
        unset($_SESSION['_google_oauth_state']);
        if (
            !is_array($savedState)
            || (int) ($savedState['expires_at'] ?? 0) < time()
            || !is_string($savedState['value'] ?? null)
            || $state === ''
            || !hash_equals((string) $savedState['value'], $state)
        ) {
            Response::redirect('/login', 'error', 'Phiên Google OAuth không hợp lệ hoặc đã hết hạn.');
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '') {
            Response::redirect('/login', 'error', 'Không nhận được mã xác thực từ Google.');
        }

        try {
            $service = new GoogleOAuthService();
            $token = $service->exchangeCode($code);
            $profile = $service->profile((string) $token['access_token']);
            $email = strtolower(trim((string) $profile['email']));
            $name = trim((string) ($profile['name'] ?? ''));
            $repo = RepositoryFactory::users();
            $isNew = $repo->findByEmail($email) === null;
            $user = Auth::resolveOrCreateProfile('', $email, $name);

            if ($user === null || !Auth::loginById((string) $user['id'])) {
                Response::redirect('/login', 'error', 'Không thể khởi tạo hồ sơ đăng nhập Google.');
            }

            if ($isNew || empty($user['placement_completed'])) {
                Response::redirect('/placement', 'success', 'Đăng nhập Google thành công! Hãy làm bài kiểm tra đầu vào.');
            }
            Response::redirect('/learn', 'success', 'Đăng nhập Google thành công!');
        } catch (RuntimeException) {
            Response::redirect('/login', 'error', 'Không thể đăng nhập bằng Google. Vui lòng thử lại.');
        }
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

        if (RepositoryFactory::useSupabaseRest()) {
            $signup = SupabaseAuth::signUp($email, $password, $name);
            if (!$signup['ok']) {
                Response::redirect('/register', 'error', 'Đăng ký thất bại: ' . $signup['error']);
            }
            if ($signup['needs_confirm']) {
                Response::redirect('/login', 'info', 'Đăng ký thành công! Vui lòng mở email để xác nhận tài khoản trước khi đăng nhập.');
            }
            $profile = Auth::resolveOrCreateProfile($signup['auth_uid'], $email, $name);
            if ($profile !== null) {
                $_SESSION['auth_user_id'] = $profile['id'];
                Response::redirect('/placement', 'success', 'Tạo tài khoản thành công! Hãy làm nhanh bài kiểm tra đầu vào để mở lộ trình phù hợp.');
            }
            Response::redirect('/login', 'error', 'Tài khoản đã tạo nhưng chưa khởi tạo được hồ sơ (vui lòng kiểm tra chính sách RLS trên Supabase).');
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
            RepositoryFactory::learning()->upsertLessonProgress($newUser['id'], (string) $firstLessons[0]['id'], ['status' => 'unlocked']);
        }
        Auth::loginById($newUser['id']);
        Response::redirect('/placement', 'success', 'Tạo tài khoản thành công! Hãy làm nhanh bài kiểm tra đầu vào để mở lộ trình phù hợp.');
    }

    public function logout(Request $request, array $params): void
    {
        Auth::logout();
        Response::redirect('/?landing=1', 'info', 'Bạn đã đăng xuất.');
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

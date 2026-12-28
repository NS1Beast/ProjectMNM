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
        $googleOAuth = new GoogleOAuthService();
        Response::view('auth/login', [
            'pageTitle' => 'Đăng nhập',
            'currentPath' => '/login',
            'googleOAuthEnabled' => $googleOAuth->isEnabled(),
            'googleOAuthMode' => $googleOAuth->mode(),
            'googleRedirectUri' => $googleOAuth->resolveRedirectUri(),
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
        $mode = $service->mode();
        if ($mode === 'disabled') {
            Response::redirect(
                '/login',
                'info',
                'Đăng nhập Google chưa được bật. Quản trị viên cần bật Google Provider trên Supabase Dashboard (hoặc điền GOOGLE_OAUTH_ENABLED=true trong .env).'
            );
        }

        $state = bin2hex(random_bytes(24));
        $nonce = bin2hex(random_bytes(16));
        $pkce = $service->generatePkce();

        $_SESSION['_google_oauth_state'] = [
            'mode' => $mode,
            'value' => $state,
            'verifier' => $pkce['verifier'],
            'nonce' => $nonce,
            'expires_at' => time() + 600,
        ];

        try {
            Response::redirect($service->authorizationUrl($state, $pkce['challenge'], $nonce));
        } catch (RuntimeException $e) {
            unset($_SESSION['_google_oauth_state']);
            error_log('[HanPlay GoogleOAuth init] ' . $e->getMessage());
            Response::redirect('/login', 'error', 'Không thể khởi tạo đăng nhập Google: ' . $e->getMessage());
        }
    }

    public function googleCallback(Request $request, array $params): void
    {
        $oauthError = trim((string) $request->query('error', ''));
        $oauthErrorDesc = trim((string) $request->query('error_description', ''));
        if ($oauthError !== '') {
            unset($_SESSION['_google_oauth_state']);
            $msg = $oauthError === 'access_denied'
                ? 'Bạn đã hủy đăng nhập bằng Google.'
                : ('Google OAuth thất bại: ' . ($oauthErrorDesc !== '' ? $oauthErrorDesc : $oauthError));
            Response::redirect('/login', 'error', $msg);
        }

        $savedState = $_SESSION['_google_oauth_state'] ?? null;
        if (
            !is_array($savedState)
            || (int) ($savedState['expires_at'] ?? 0) < time()
            || !is_string($savedState['value'] ?? null)
        ) {
            unset($_SESSION['_google_oauth_state']);
            Response::redirect('/login', 'error', 'Phiên đăng nhập Google đã hết hạn hoặc không hợp lệ. Vui lòng thử lại.');
        }

        $mode = (string) ($savedState['mode'] ?? 'direct');
        $expectedState = (string) $savedState['value'];
        $verifier = (string) ($savedState['verifier'] ?? '');
        $nonce = (string) ($savedState['nonce'] ?? '');
        $code = trim((string) $request->query('code', ''));

        // Kiểm tra state chống CSRF: Direct dùng ?state=..., Supabase PKCE dùng ?app_state=... gắn trong redirect_to
        $incomingState = $mode === 'supabase'
            ? (string) $request->query('app_state', (string) $request->query('state', ''))
            : (string) $request->query('state', '');

        if ($incomingState === '' || !hash_equals($expectedState, $incomingState)) {
            unset($_SESSION['_google_oauth_state']);
            Response::redirect('/login', 'error', 'Xác thực trạng thái (state) Google OAuth không khớp. Vui lòng thử lại.');
        }

        // Trường hợp Supabase trả token trong URL hash (#access_token=...) thay vì ?code=... (Implicit flow fallback)
        if ($mode === 'supabase' && $code === '') {
            // Giữ lại state trong session thêm ngắn hạn để xác thực POST /auth/google/session
            Response::view('auth/oauth_bridge', [
                'pageTitle' => 'Đang hoàn tất đăng nhập Google',
                'currentPath' => '/auth/google/callback',
                'appState' => $expectedState,
            ], 'guest');
            return;
        }

        unset($_SESSION['_google_oauth_state']);
        if ($code === '') {
            Response::redirect('/login', 'error', 'Không nhận được mã xác thực từ Google.');
        }

        try {
            if ($mode === 'supabase') {
                $sb = SupabaseAuth::exchangePkceCode($code, $verifier);
                if (!$sb['ok']) {
                    error_log('[HanPlay Supabase PKCE] ' . $sb['error']);
                    Response::redirect('/login', 'error', 'Không thể hoàn tất đăng nhập Google: ' . $sb['error']);
                }
                $this->finishOAuthSession($sb['auth_uid'], $sb['email'], $sb['name']);
                return;
            }

            // Chế độ Direct Google OAuth
            $service = new GoogleOAuthService();
            $token = $service->exchangeCode($code, $verifier);
            $idToken = is_string($token['id_token'] ?? null) ? (string) $token['id_token'] : '';

            // Nếu đang dùng Supabase REST + RLS: đổi Google id_token thành Supabase Auth JWT thật!
            if (RepositoryFactory::useSupabaseRest()) {
                if ($idToken === '') {
                    Response::redirect('/login', 'error', 'Google không trả về ID Token để đồng bộ phiên Supabase Auth.');
                }
                $sb = SupabaseAuth::signInWithIdToken('google', $idToken, $nonce !== '' ? $nonce : null);
                if (!$sb['ok']) {
                    error_log('[HanPlay Google->Supabase id_token] ' . $sb['error']);
                    Response::redirect('/login', 'error', 'Không thể đồng bộ tài khoản Google với Supabase Auth: ' . $sb['error']);
                }
                $this->finishOAuthSession($sb['auth_uid'], $sb['email'], $sb['name']);
                return;
            }

            // Chế độ PDO / Local (không dùng Supabase Auth)
            $profile = $service->profile((string) $token['access_token']);
            $email = strtolower(trim((string) $profile['email']));
            $name = trim((string) ($profile['name'] ?? ''));
            $this->finishOAuthSession('', $email, $name);
        } catch (RuntimeException $e) {
            error_log('[HanPlay GoogleOAuth callback] ' . $e->getMessage());
            Response::redirect('/login', 'error', 'Không thể đăng nhập bằng Google. Vui lòng thử lại.');
        }
    }

    /**
     * Tiếp nhận access_token từ trang cầu nối (Implicit #access_token fallback), xác minh trực tiếp với Supabase /auth/v1/user.
     */
    public function googleSessionBridge(Request $request, array $params): void
    {
        $savedState = $_SESSION['_google_oauth_state'] ?? null;
        unset($_SESSION['_google_oauth_state']);

        $appState = (string) $request->input('app_state', '');
        if (
            !is_array($savedState)
            || (int) ($savedState['expires_at'] ?? 0) < time()
            || !is_string($savedState['value'] ?? null)
            || $appState === ''
            || !hash_equals((string) $savedState['value'], $appState)
        ) {
            Response::redirect('/login', 'error', 'Phiên xác thực Google đã hết hạn. Vui lòng đăng nhập lại.');
        }

        $accessToken = trim((string) $request->input('access_token', ''));
        $refreshToken = trim((string) $request->input('refresh_token', ''));
        $expiresIn = (int) $request->input('expires_in', 3600);

        $sb = SupabaseAuth::establishFromAccessToken($accessToken, $refreshToken, $expiresIn);
        if (!$sb['ok']) {
            error_log('[HanPlay OAuth bridge] ' . $sb['error']);
            Response::redirect('/login', 'error', 'Xác minh phiên Google thất bại: ' . $sb['error']);
        }

        $this->finishOAuthSession($sb['auth_uid'], $sb['email'], $sb['name']);
    }

    private function finishOAuthSession(string $authUid, string $email, string $name): void
    {
        $result = Auth::completeOAuthLogin($authUid, $email, $name);
        if (!$result['ok'] || !is_array($result['user'])) {
            Response::redirect('/login', 'error', $result['error'] !== '' ? $result['error'] : 'Không thể khởi tạo hồ sơ đăng nhập Google.');
        }

        $user = $result['user'];
        if ($result['is_new'] || empty($user['placement_completed'])) {
            Response::redirect('/placement', 'success', 'Đăng nhập Google thành công! Hãy làm bài kiểm tra đầu vào để mở lộ trình phù hợp.');
        }
        Response::redirect('/learn', 'success', 'Đăng nhập Google thành công! Chúc bạn học vui vẻ.');
    }

    public function showRegister(Request $request, array $params): void
    {
        if (Auth::check()) {
            Response::redirect('/learn');
        }
        $googleOAuth = new GoogleOAuthService();
        Response::view('auth/register', [
            'pageTitle' => 'Đăng ký tài khoản',
            'currentPath' => '/register',
            'googleOAuthEnabled' => $googleOAuth->isEnabled(),
            'googleOAuthMode' => $googleOAuth->mode(),
            'googleRedirectUri' => $googleOAuth->resolveRedirectUri(),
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
                Response::redirect('/login', 'error', $signup['error'] !== '' ? $signup['error'] : 'Tài khoản chưa được tự động kích hoạt trên Supabase Auth.');
            }
            $result = Auth::completeOAuthLogin($signup['auth_uid'], $email, $name);
            if ($result['ok']) {
                Response::redirect('/placement', 'success', 'Tạo tài khoản thành công! Hãy làm nhanh bài kiểm tra đầu vào để mở lộ trình phù hợp.');
            }
            Response::redirect('/login', 'error', $result['error'] !== '' ? $result['error'] : 'Tài khoản đã tạo nhưng chưa khởi tạo được hồ sơ (vui lòng kiểm tra chính sách RLS trên Supabase).');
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

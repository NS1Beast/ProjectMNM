<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ContextController;
use App\Controllers\DeckController;
use App\Controllers\GrammarController;
use App\Controllers\LearnController;
use App\Controllers\LessonController;
use App\Controllers\PlacementController;
use App\Controllers\PracticeController;
use App\Controllers\ProfileController;
use App\Controllers\SocialController;
use App\Controllers\StoreController;
use App\Core\Autoloader;
use App\Core\Env;
use App\Core\Request;
use App\Core\Router;

$baseDir = dirname(__DIR__);
require_once $baseDir . '/app/Core/Autoloader.php';
Autoloader::register($baseDir);
Env::load($baseDir);
require_once $baseDir . '/app/Core/Helpers.php';

date_default_timezone_set((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$router = new Router();

// Module A: Landing, Auth, Daily Quests, Profile
$router->get('/', [AuthController::class, 'landing']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/auth/google', [AuthController::class, 'googleLogin']);
$router->get('/auth/google/callback', [AuthController::class, 'googleCallback']);
$router->post('/auth/google/session', [AuthController::class, 'googleSessionBridge']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->post('/quests/claim', [AuthController::class, 'claimQuest']);

$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile/update', [ProfileController::class, 'update']);

// Module B: Placement Test & Learning Path + Guidebook
$router->get('/placement', [PlacementController::class, 'show']);
$router->post('/placement', [PlacementController::class, 'submit']);
$router->get('/learn', [LearnController::class, 'index']);
$router->post('/learn/toggle-free-unlock', [LearnController::class, 'toggleFreeUnlock']);
$router->get('/units/{id}/guidebook', [LearnController::class, 'guidebook']);

// Module C: Lesson Player & Grammar Library
$router->get('/lesson/{id}', [LessonController::class, 'play']);
$router->post('/api/lesson/check', [LessonController::class, 'checkAnswer']);
$router->post('/api/lesson/{id}/complete', [LessonController::class, 'complete']);
$router->post('/api/exercises/comment', [LessonController::class, 'addComment']);
$router->post('/api/exercises/report', [LessonController::class, 'reportError']);

$router->get('/grammar', [GrammarController::class, 'index']);
$router->get('/grammar/{slug}', [GrammarController::class, 'show']);

// Module D: Practice Hub & SRS SM-2
$router->get('/practice', [PracticeController::class, 'hub']);
$router->get('/practice/mistakes', [PracticeController::class, 'mistakes']);
$router->post('/api/practice/mistakes/check', [PracticeController::class, 'resolveMistakeCheck']);
$router->get('/practice/weak-words', [PracticeController::class, 'weakWords']);
$router->get('/practice/srs', [PracticeController::class, 'srs']);
$router->post('/api/srs/review', [PracticeController::class, 'reviewSrs']);
$router->post('/practice/srs/enqueue-system', [PracticeController::class, 'enqueueSystemVocab']);
$router->get('/practice/dictation', [PracticeController::class, 'dictation']);
$router->post('/api/practice/dictation/check', [PracticeController::class, 'checkDictation']);
$router->get('/practice/reading', [PracticeController::class, 'reading']);
$router->post('/api/practice/reading/save-word', [PracticeController::class, 'saveReadingWord']);
$router->get('/practice/pronunciation', [PracticeController::class, 'pronunciation']);
$router->get('/practice/rapid', [PracticeController::class, 'rapidReview']);
$router->get('/practice/match', [PracticeController::class, 'matchMadness']);
$router->post('/api/practice/speed-reward', [PracticeController::class, 'speedReward']);

// Module E: Custom Multilingual Vocabulary Decks & System Vocab
$router->get('/vocab', [DeckController::class, 'index']);
$router->get('/decks/create', [DeckController::class, 'createForm']);
$router->post('/decks/create', [DeckController::class, 'store']);
$router->get('/decks/csv-template', [DeckController::class, 'csvTemplate']);
$router->get('/decks/{id}', [DeckController::class, 'show']);
$router->get('/decks/{id}/edit', [DeckController::class, 'editForm']);
$router->post('/decks/{id}/edit', [DeckController::class, 'update']);
$router->post('/decks/{id}/delete', [DeckController::class, 'delete']);
$router->post('/decks/{id}/cards/create', [DeckController::class, 'storeCard']);
$router->post('/decks/{id}/cards/{cardId}/edit', [DeckController::class, 'updateCard']);
$router->post('/decks/{id}/cards/{cardId}/delete', [DeckController::class, 'deleteCard']);
$router->get('/decks/{id}/export-csv', [DeckController::class, 'exportCsv']);
$router->post('/decks/{id}/import-csv', [DeckController::class, 'importCsv']);
$router->get('/decks/{id}/study/{mode}', [DeckController::class, 'study']);
$router->post('/api/decks/{id}/study-complete', [DeckController::class, 'studyComplete']);

// Module F: Context (Stories, Radio, Adventures)
$router->get('/context', [ContextController::class, 'index']);
$router->get('/context/stories/{id}', [ContextController::class, 'story']);
$router->get('/context/radio/{id}', [ContextController::class, 'radio']);
$router->get('/context/adventures/{id}', [ContextController::class, 'adventure']);
$router->post('/api/context/complete', [ContextController::class, 'completeContext']);

// Module G: Social, League, Friends, Friend Quests
$router->get('/social', [SocialController::class, 'index']);
$router->post('/social/friends/add', [SocialController::class, 'addFriend']);
$router->post('/social/nudge', [SocialController::class, 'nudgeFriend']);
$router->post('/social/toggle-league', [SocialController::class, 'toggleLeague']);

// Module H: Admin CMS
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->post('/admin/reports/{id}', [AdminController::class, 'updateReport']);
$router->get('/admin/content', [AdminController::class, 'content']);
$router->post('/admin/content/save', [AdminController::class, 'saveContent']);
$router->post('/admin/content/delete', [AdminController::class, 'deleteContent']);
$router->get('/admin/import', [AdminController::class, 'importView']);
$router->post('/admin/import', [AdminController::class, 'importPreviewOrCommit']);

// Module I: Store, Server-side Pricing Recalculation & 2-Admin Maker-Checker
$router->get('/store', [StoreController::class, 'index']);
$router->post('/api/store/quote', [StoreController::class, 'quoteApi']);
$router->post('/api/store/tamper-alert', [StoreController::class, 'reportDomTamper']);
$router->post('/store/checkout', [StoreController::class, 'checkout']);
$router->get('/admin/pricing', [StoreController::class, 'adminPricing']);
$router->post('/admin/pricing/promotions', [StoreController::class, 'adminCreatePromotion']);
$router->post('/admin/pricing/promotions/{id}/review', [StoreController::class, 'adminReviewPromotion']);
$router->post('/admin/pricing/orders/{id}/review', [StoreController::class, 'adminReviewOrder']);

$request = new Request();
try {
    $router->dispatch($request);
} catch (\Throwable $e) {
    error_log('[HanPlay Unhandled Exception] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $isApi = str_starts_with($request->path(), '/api/') || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
    if ($isApi) {
        \App\Core\Response::json([
            'ok' => false,
            'error' => 'Kết nối tới máy chủ dữ liệu đang tạm chậm. Vui lòng thử lại sau vài giây.',
        ], 503);
    }
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    $retryUrl = htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>HanPlay · Tạm gián đoạn kết nối</title>'
        . '<style>body{font-family:system-ui,-apple-system,sans-serif;background:#F0F7FF;color:#0F2942;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;}'
        . '.card{background:#fff;border:2px solid #BAE6FD;box-shadow:0 6px 0 #BAE6FD;border-radius:24px;max-width:460px;width:100%;padding:28px;text-align:center;}'
        . 'h1{margin:0 0 10px;font-size:20px;font-weight:900;color:#0284C7;}p{font-size:14px;color:#476582;line-height:1.5;margin:0 0 18px;}'
        . '.btn{display:inline-block;background:#0284C7;color:#fff;font-weight:800;text-decoration:none;padding:10px 20px;border-radius:16px;border:2px solid #0369A1;box-shadow:0 4px 0 #0369A1;}'
        . '.detail{margin-top:16px;font-size:11px;color:#64748B;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px;padding:8px;word-break:break-word;}</style></head>'
        . '<body><div class="card"><h1>Kết nối tới Supabase tạm thời chậm</h1>'
        . '<p>Hệ thống đã tự động thử kết nối lại nhưng đường truyền hiện đang chập chờn. Bạn hãy bấm nút bên dưới để tải lại trang ngay.</p>'
        . '<a class="btn" href="' . $retryUrl . '">Thử tải lại trang</a>'
        . '<div class="detail">' . $safeMsg . '</div></div></body></html>';
}

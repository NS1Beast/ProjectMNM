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
$router->post('/store/checkout', [StoreController::class, 'checkout']);
$router->get('/admin/pricing', [StoreController::class, 'adminPricing']);
$router->post('/admin/pricing/promotions', [StoreController::class, 'adminCreatePromotion']);
$router->post('/admin/pricing/promotions/{id}/review', [StoreController::class, 'adminReviewPromotion']);
$router->post('/admin/pricing/orders/{id}/review', [StoreController::class, 'adminReviewOrder']);

$router->dispatch(new Request());

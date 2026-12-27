<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\GamificationService;

final class ContextController
{
    public function index(Request $request, array $params): void
    {
        Auth::requireAuth();
        $repo = RepositoryFactory::context();
        if ($repo instanceof \App\Repositories\Supabase\SupabaseContextRepository) {
            $repo->warmAll();
        }
        Response::view('context/index', [
            'pageTitle' => 'Ngữ cảnh thực tế — Truyện hội thoại, Đài phát thanh & Nhập vai',
            'currentPath' => '/context',
            'stories' => $repo->allStories(),
            'radios' => $repo->allRadioEpisodes(),
            'adventures' => $repo->allAdventures(),
        ]);
    }

    public function story(Request $request, array $params): void
    {
        Auth::requireAuth();
        $story = RepositoryFactory::context()->findStory((string) ($params['id'] ?? ''));
        if ($story === null) {
            Response::redirect('/context', 'error', 'Không tìm thấy truyện hội thoại.');
        }

        Response::view('context/story', [
            'pageTitle' => 'Truyện hội thoại: ' . $story['title'],
            'currentPath' => '/context',
            'story' => $story,
            'extraScripts' => ['context-player.js'],
        ]);
    }

    public function radio(Request $request, array $params): void
    {
        Auth::requireAuth();
        $episode = RepositoryFactory::context()->findRadioEpisode((string) ($params['id'] ?? ''));
        if ($episode === null) {
            Response::redirect('/context', 'error', 'Không tìm thấy chương trình phát thanh.');
        }

        Response::view('context/radio', [
            'pageTitle' => 'Đài phát thanh: ' . $episode['title'],
            'currentPath' => '/context',
            'episode' => $episode,
            'extraScripts' => ['context-player.js'],
        ]);
    }

    public function adventure(Request $request, array $params): void
    {
        Auth::requireAuth();
        $adventure = RepositoryFactory::context()->findAdventure((string) ($params['id'] ?? ''));
        if ($adventure === null) {
            Response::redirect('/context', 'error', 'Không tìm thấy kịch bản nhập vai.');
        }

        Response::view('context/adventure', [
            'pageTitle' => 'Nhập vai tình huống: ' . $adventure['title'],
            'currentPath' => '/context',
            'adventure' => $adventure,
            'extraScripts' => ['context-player.js'],
        ]);
    }

    public function completeContext(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $kind = (string) $request->input('kind', 'story');
        $xp = max(10, min(50, (int) $request->input('xp', 20)));
        $skill = $kind === 'radio' ? 'listening' : 'reading';
        $reward = (new GamificationService())->recordActivity($user['id'], $xp, 4, 0, 95, $skill);
        Response::json(['ok' => true, 'xp_earned' => $reward['xp_earned'] ?? $xp]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;

final class ProfileController
{
    public function index(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $cefrBand = cefr_from_score((int) ($user['cefr_score'] ?? 20));
        $suits = app_config('avatar_suits', []);
        $learnRepo = RepositoryFactory::learning();
        if ($learnRepo instanceof \App\Repositories\Supabase\SupabaseLearningRepository) {
            $learnRepo->warmProfile($user['id']);
        }
        $progress = $learnRepo->progressForUser($user['id']);
        $decks = RepositoryFactory::customDecks()->decksForUser($user['id']);
        $srsCards = $learnRepo->srsCardsForUser($user['id']);

        $completedCount = count(array_filter($progress, static fn ($p) => in_array($p['status'] ?? '', ['completed', 'legendary'], true)));
        $legendaryCount = count(array_filter($progress, static fn ($p) => ($p['status'] ?? '') === 'legendary'));

        Response::view('profile/index', [
            'pageTitle' => 'Hồ sơ học tập',
            'currentPath' => '/profile',
            'user' => $user,
            'cefrBand' => $cefrBand,
            'suits' => $suits,
            'stats' => [
                'completed_lessons' => $completedCount,
                'legendary_lessons' => $legendaryCount,
                'custom_decks' => count($decks),
                'srs_total' => count($srsCards),
            ],
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $name = trim((string) $request->input('name', $user['name']));
        $dailyMinutes = max(5, min(120, (int) $request->input('daily_goal_minutes', 15)));
        $dailySrs = max(5, min(100, (int) $request->input('daily_goal_srs', 15)));
        $leagueOptIn = (bool) $request->input('league_opt_in', false);
        $suitId = trim((string) $request->input('avatar_suit_id', (string) ($user['avatar_suit_id'] ?? 'starter-owl')));

        $unlocked = is_array($user['unlocked_suits'] ?? null) ? $user['unlocked_suits'] : ['starter-owl'];
        if (!in_array($suitId, $unlocked, true)) {
            $suitId = (string) ($user['avatar_suit_id'] ?? 'starter-owl');
        }

        RepositoryFactory::users()->update($user['id'], [
            'name' => $name !== '' ? $name : $user['name'],
            'daily_goal_minutes' => $dailyMinutes,
            'daily_goal_srs' => $dailySrs,
            'league_opt_in' => $leagueOptIn,
            'avatar_suit_id' => $suitId,
        ]);

        Response::redirect('/profile', 'success', 'Đã lưu cài đặt hồ sơ học tập!');
    }
}

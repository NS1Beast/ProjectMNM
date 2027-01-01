<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;

final class SocialController
{
    public function index(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $socialRepo = RepositoryFactory::social();
        if ($socialRepo instanceof \App\Repositories\Supabase\SupabaseSocialRepository) {
            $socialRepo->warmSocialPage($user['id']);
        }
        $optIn = !empty($user['league_opt_in']);

        $rawLeaderboard = $socialRepo->leaderboard(50);
        $leagueMembers = [];
        $hasSelf = false;

        foreach ($rawLeaderboard as $m) {
            $isSelf = (($m['user_id'] ?? '') === $user['id']);
            if ($isSelf) {
                $hasSelf = true;
                if (!$optIn) {
                    continue;
                }
                $m['name'] = (string) ($user['name'] ?? $m['name']);
                $m['weekly_xp'] = (int) ($user['weekly_xp'] ?? $m['weekly_xp']);
                $m['cefr'] = (string) ($user['cefr_level'] ?? $m['cefr']);
                $m['avatar'] = avatar_emoji_for_suit((string) ($user['avatar_suit_id'] ?? 'starter-owl'));
                $m['is_self'] = true;
            }
            $leagueMembers[] = $m;
        }

        if ($optIn && !$hasSelf) {
            $leagueMembers[] = [
                'user_id' => $user['id'],
                'name' => (string) ($user['name'] ?? 'Bạn'),
                'avatar' => avatar_emoji_for_suit((string) ($user['avatar_suit_id'] ?? 'starter-owl')),
                'weekly_xp' => (int) ($user['weekly_xp'] ?? 0),
                'cefr' => (string) ($user['cefr_level'] ?? 'A1'),
                'is_self' => true,
            ];
        }

        usort($leagueMembers, static fn ($a, $b) => ((int) ($b['weekly_xp'] ?? 0)) <=> ((int) ($a['weekly_xp'] ?? 0)));

        $currentTierCode = (string) ($user['league_tier_code'] ?? league_tier_for_xp((int) ($user['xp_total'] ?? 0)));
        $tournamentCfg = app_config('league_tournament', []);
        $weekNum = (int) date('W');
        $totalRounds = max(1, (int) ($tournamentCfg['total_rounds'] ?? 3));
        $tournament = [
            'active' => $currentTierCode === 'diamond',
            'current_round' => (($weekNum - 1) % $totalRounds) + 1,
            'total_rounds' => $totalRounds,
            'top_advance_count' => (int) ($tournamentCfg['top_advance_count'] ?? 5),
            'round_names' => is_array($tournamentCfg['round_names'] ?? null) ? $tournamentCfg['round_names'] : [],
        ];

        $friends = $socialRepo->friendsForUser($user['id']);
        $friendQuest = $socialRepo->activeFriendQuestForUser($user['id']);

        Response::view('social/index', [
            'pageTitle' => 'Bảng xếp hạng, Bạn bè & Nhiệm vụ',
            'currentPath' => '/social',
            'user' => $user,
            'tiers' => app_config('league_tiers', []),
            'currentTierCode' => $currentTierCode,
            'tournament' => $tournament,
            'leagueMembers' => $leagueMembers,
            'leagueOptIn' => $optIn,
            'friends' => $friends,
            'friendQuest' => $friendQuest,
        ]);
    }

    public function addFriend(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $email = trim((string) $request->input('friend_email', ''));
        $result = RepositoryFactory::social()->addFriendByEmail($user['id'], $email);
        Response::redirect('/social?tab=friends', $result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function nudgeFriend(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $friendshipId = trim((string) $request->input('friend_id', ''));
        $nudgedName = RepositoryFactory::social()->nudgeFriend($user['id'], $friendshipId);

        Response::redirect('/social?tab=friends', 'success', $nudgedName !== null
            ? 'Đã gửi lời nhắc giữ chuỗi học chung tới ' . $nudgedName . '!'
            : 'Đã ghi nhận nhắc nhở!');
    }

    public function toggleLeague(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $next = empty($user['league_opt_in']);
        RepositoryFactory::users()->update($user['id'], ['league_opt_in' => $next]);
        \App\Repositories\Supabase\SupabaseSocialRepository::clearLeaderboardCache();
        Response::redirect('/social', 'success', $next
            ? 'Bạn đã bật lại chế độ tham gia Bảng xếp hạng tuần.'
            : 'Đã ẩn bạn khỏi Bảng xếp hạng tuần — học tập thư thả không áp lực!');
    }
}

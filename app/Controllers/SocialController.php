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
        $social = $socialRepo->getSocialState();

        $leagueMembers = is_array($social['league_members'] ?? null) ? $social['league_members'] : [];
        // Đảm bảo học viên hiện tại xuất hiện nếu bật tham gia League, và ẩn đi nếu đã tắt League
        $optIn = !empty($user['league_opt_in']);
        $membersFiltered = [];
        $hasSelf = false;
        foreach ($leagueMembers as $m) {
            if (($m['user_id'] ?? '') === $user['id']) {
                $hasSelf = true;
                if ($optIn) {
                    $m['name'] = $user['name'];
                    $m['weekly_xp'] = (int) ($user['weekly_xp'] ?? 0);
                    $m['cefr'] = (string) ($user['cefr_level'] ?? 'A1');
                    $m['is_self'] = true;
                    $membersFiltered[] = $m;
                }
            } else {
                $membersFiltered[] = $m;
            }
        }
        if ($optIn && !$hasSelf) {
            $membersFiltered[] = [
                'user_id' => $user['id'],
                'name' => $user['name'],
                'avatar' => '🦉',
                'weekly_xp' => (int) ($user['weekly_xp'] ?? 0),
                'cefr' => (string) ($user['cefr_level'] ?? 'A1'),
                'is_self' => true,
            ];
        }
        usort($membersFiltered, static fn ($a, $b) => ((int) ($b['weekly_xp'] ?? 0)) <=> ((int) ($a['weekly_xp'] ?? 0)));

        $friends = array_slice(is_array($social['friends'] ?? null) ? $social['friends'] : [], 0, 5);

        Response::view('social/index', [
            'pageTitle' => 'Bảng xếp hạng, Bạn bè & Nhiệm vụ',
            'currentPath' => '/social',
            'user' => $user,
            'tiers' => app_config('league_tiers', []),
            'currentTierCode' => (string) ($social['current_tier_code'] ?? 'diamond'),
            'tournament' => $social['diamond_tournament'] ?? [],
            'leagueMembers' => $membersFiltered,
            'leagueOptIn' => $optIn,
            'friends' => $friends,
            'friendQuest' => $social['friend_quest'] ?? null,
        ]);
    }

    public function nudgeFriend(Request $request, array $params): void
    {
        Auth::requireAuth();
        $friendId = trim((string) $request->input('friend_id', ''));
        $socialRepo = RepositoryFactory::social();
        $social = $socialRepo->getSocialState();

        $nudgedName = '';
        if (isset($social['friends']) && is_array($social['friends'])) {
            foreach ($social['friends'] as &$fr) {
                if (($fr['id'] ?? '') === $friendId) {
                    $fr['nudged_today'] = true;
                    $nudgedName = (string) ($fr['name'] ?? 'bạn bè');
                    break;
                }
            }
            unset($fr);
            $socialRepo->saveSocialState($social);
        }

        Response::redirect('/social', 'success', $nudgedName !== ''
            ? 'Đã gửi lời nhắc (Nudge) giữ Friend Streak tới ' . $nudgedName . '!'
            : 'Đã gửi nhắc nhở!');
    }

    public function toggleLeague(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $next = empty($user['league_opt_in']);
        RepositoryFactory::users()->update($user['id'], ['league_opt_in' => $next]);
        Response::redirect('/social', 'success', $next
            ? 'Bạn đã bật lại chế độ tham gia Bảng xếp hạng tuần.'
            : 'Đã ẩn bạn khỏi Bảng xếp hạng tuần — học tập thư thả không áp lực!');
    }
}

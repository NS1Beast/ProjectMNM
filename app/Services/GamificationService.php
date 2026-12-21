<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\RepositoryFactory;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

final class GamificationService
{
    public function isBoostActive(array $user): bool
    {
        $until = (string) ($user['xp_boost_until'] ?? '');
        if ($until === '') {
            return false;
        }
        try {
            $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
            return (new DateTimeImmutable($until)) > (new DateTimeImmutable('now', $tz));
        } catch (\Throwable) {
            return false;
        }
    }

    public function recordActivity(
        string $userId,
        int $baseXp,
        int $studyMinutes = 0,
        int $srsReviewed = 0,
        ?int $accuracy = null,
        string $skillKey = 'vocabulary'
    ): array {
        $userRepo = RepositoryFactory::users();
        $user = $userRepo->findById($userId);
        if ($user === null) {
            return ['xp_earned' => 0];
        }

        $boosted = $this->isBoostActive($user);
        $xpEarned = $boosted ? $baseXp * 2 : $baseXp;

        $totalXp = ((int) ($user['xp_total'] ?? 0)) + $xpEarned;
        $weeklyXp = ((int) ($user['weekly_xp'] ?? 0)) + $xpEarned;

        // Cập nhật Streak & lịch học hôm nay
        $today = today_date();
        $streakHistory = is_array($user['streak_history'] ?? null) ? $user['streak_history'] : [];
        $streakCount = (int) ($user['streak_days'] ?? 0);
        $freezes = (int) ($user['streak_freezes'] ?? 0);
        $perfectWeeks = (int) ($user['perfect_weeks'] ?? 0);
        $awardedFreeze = false;

        if (!in_array($today, $streakHistory, true)) {
            $streakHistory[] = $today;
            $streakCount++;
            // Tặng Streak Freeze miễn phí mỗi mốc 7 ngày chăm chỉ (tối đa giữ 5)
            if ($streakCount > 0 && $streakCount % 7 === 0) {
                $perfectWeeks++;
                if ($freezes < 5) {
                    $freezes++;
                    $awardedFreeze = true;
                }
            }
        }

        // Cập nhật điểm tiến độ CEFR nội bộ (0–160) tăng nhẹ theo XP & độ chính xác
        $cefrScore = (int) ($user['cefr_score'] ?? 20);
        $cefrGain = $accuracy !== null && $accuracy >= 80 ? 2 : ($xpEarned >= 15 ? 1 : 0);
        $cefrScore = min(160, $cefrScore + $cefrGain);
        $cefrBand = cefr_from_score($cefrScore);

        // Cập nhật Daily Quests (đo theo phút học, số thẻ SRS, độ chính xác)
        $quests = is_array($user['daily_quests'] ?? null) ? $user['daily_quests'] : [];
        foreach ($quests as &$quest) {
            $type = $quest['metric'] ?? '';
            if ($type === 'study_minutes' && $studyMinutes > 0) {
                $quest['current'] = min((int) $quest['target'], ((int) $quest['current']) + $studyMinutes);
            } elseif ($type === 'srs_reviews' && $srsReviewed > 0) {
                $quest['current'] = min((int) $quest['target'], ((int) $quest['current']) + $srsReviewed);
            } elseif ($type === 'accuracy_sessions' && $accuracy !== null && $accuracy >= 80) {
                $quest['current'] = min((int) $quest['target'], ((int) $quest['current']) + 1);
            }
            if ((int) $quest['current'] >= (int) $quest['target']) {
                $quest['completed'] = true;
            }
        }
        unset($quest);

        // Cập nhật biểu đồ kỹ năng
        $skills = is_array($user['skills'] ?? null) ? $user['skills'] : [
            'vocabulary' => 60,
            'grammar' => 55,
            'listening' => 50,
            'reading' => 65,
            'pronunciation' => 45,
        ];
        if (isset($skills[$skillKey])) {
            $skills[$skillKey] = min(100, ((int) $skills[$skillKey]) + ($accuracy === null || $accuracy >= 70 ? 2 : 1));
        }

        // Mở khóa Avatar Suits đạt mốc XP
        $unlockedSuits = is_array($user['unlocked_suits'] ?? null) ? $user['unlocked_suits'] : ['starter-owl'];
        foreach (app_config('avatar_suits', []) as $suit) {
            if ($totalXp >= (int) $suit['req_xp'] && !in_array($suit['id'], $unlockedSuits, true)) {
                $unlockedSuits[] = $suit['id'];
            }
        }

        $userRepo->update($userId, [
            'xp_total' => $totalXp,
            'weekly_xp' => $weeklyXp,
            'streak_days' => $streakCount,
            'streak_freezes' => $freezes,
            'perfect_weeks' => $perfectWeeks,
            'streak_history' => $streakHistory,
            'cefr_score' => $cefrScore,
            'cefr_level' => $cefrBand['level'],
            'daily_quests' => $quests,
            'skills' => $skills,
            'unlocked_suits' => $unlockedSuits,
        ]);

        // Đồng bộ XP vào Bảng xếp hạng tuần & Friend Quest
        $socialRepo = RepositoryFactory::social();
        $social = $socialRepo->getSocialState();
        if (isset($social['league_members']) && is_array($social['league_members'])) {
            foreach ($social['league_members'] as &$member) {
                if (($member['user_id'] ?? '') === $userId) {
                    $member['weekly_xp'] = $weeklyXp;
                }
            }
            unset($member);
        }
        if (isset($social['friend_quest']['current_xp'])) {
            $social['friend_quest']['current_xp'] = min(
                (int) ($social['friend_quest']['target_xp'] ?? 500),
                ((int) $social['friend_quest']['current_xp']) + $xpEarned
            );
        }
        $socialRepo->saveSocialState($social);

        return [
            'xp_earned' => $xpEarned,
            'boosted' => $boosted,
            'cefr_score' => $cefrScore,
            'cefr_level' => $cefrBand['level'],
            'awarded_freeze' => $awardedFreeze,
        ];
    }

    public function claimQuestBoost(string $userId, string $questId): bool
    {
        $userRepo = RepositoryFactory::users();
        $user = $userRepo->findById($userId);
        if ($user === null) {
            return false;
        }
        $quests = is_array($user['daily_quests'] ?? null) ? $user['daily_quests'] : [];
        $claimed = false;
        foreach ($quests as &$quest) {
            if (($quest['id'] ?? '') === $questId && !empty($quest['completed']) && empty($quest['claimed'])) {
                $quest['claimed'] = true;
                $claimed = true;
            }
        }
        unset($quest);

        if (!$claimed) {
            return false;
        }

        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
        $boostUntil = (new DateTimeImmutable('now', $tz))->add(new DateInterval('PT15M'))->format(\DateTimeInterface::ATOM);

        $userRepo->update($userId, [
            'daily_quests' => $quests,
            'xp_boost_until' => $boostUntil,
            'xp_total' => ((int) ($user['xp_total'] ?? 0)) + 25,
        ]);

        return true;
    }
}

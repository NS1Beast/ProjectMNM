<?php

declare(strict_types=1);

namespace App\Services;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Thuật toán lặp lại ngắt quãng SM-2 chuẩn xác & minh bạch.
 * 4 mức tự đánh giá:
 *  - again (q=1): Quên, reset repetitions=0, tăng lapses, ôn lại sau 0-1 ngày
 *  - hard  (q=3): Nhớ khó, khoảng cách ngắn hơn Good, giảm nhẹ ease_factor
 *  - good  (q=4): Nhớ tốt, khoảng cách tiêu chuẩn SM-2 (1 -> 6 -> interval * EF)
 *  - easy  (q=5): Rất dễ, thưởng thêm ease_factor & hệ số easy_bonus
 */
final class Sm2Service
{
    public const RATINGS = ['again', 'hard', 'good', 'easy'];

    public function review(array $card, string $rating, ?DateTimeImmutable $now = null): array
    {
        $rating = strtolower($rating);
        if (!in_array($rating, self::RATINGS, true)) {
            $rating = 'good';
        }

        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = $now ?? new DateTimeImmutable('now', $tz);

        $repetitions = (int) ($card['repetitions'] ?? 0);
        $interval = (int) ($card['interval_days'] ?? 0);
        $ef = (float) ($card['ease_factor'] ?? app_config('sm2.default_ease_factor', 2.5));
        $lapses = (int) ($card['lapses'] ?? 0);
        $minEf = (float) app_config('sm2.min_ease_factor', 1.3);

        $quality = match ($rating) {
            'again' => 1,
            'hard'  => 3,
            'good'  => 4,
            'easy'  => 5,
        };

        if ($quality < 3) {
            $repetitions = 0;
            $interval = 1;
            $lapses++;
            $ef = max($minEf, round($ef - 0.2, 2));
            // Lại ngay trong phiên (hoặc sau 10 phút) - ghi interval_days = 0 để đánh dấu cần ôn lại sớm
            $nextReview = $now->add(new DateInterval('PT10M'));
            $displayDays = 0;
        } else {
            // Công thức cập nhật Ease Factor của SM-2: EF' = EF + (0.1 - (5-q)*(0.08 + (5-q)*0.02))
            $delta = 0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02);
            $ef = max($minEf, round($ef + $delta, 2));

            if ($repetitions === 0) {
                $interval = match ($rating) {
                    'hard' => 1,
                    'good' => 1,
                    'easy' => 4,
                };
            } elseif ($repetitions === 1) {
                $interval = match ($rating) {
                    'hard' => 3,
                    'good' => 6,
                    'easy' => 9,
                };
            } else {
                $base = (int) max(1, round($interval * $ef));
                $interval = match ($rating) {
                    'hard' => (int) max($interval + 1, round($interval * (float) app_config('sm2.hard_interval_multiplier', 1.2))),
                    'good' => $base,
                    'easy' => (int) max($base + 2, round($base * (float) app_config('sm2.easy_bonus', 1.3))),
                };
            }
            $repetitions++;
            $nextReview = $now->add(new DateInterval('P' . $interval . 'D'));
            $displayDays = $interval;
        }

        return array_merge($card, [
            'repetitions' => $repetitions,
            'interval_days' => $displayDays,
            'ease_factor' => $ef,
            'lapses' => $lapses,
            'last_rating' => $rating,
            'last_reviewed_at' => $now->format(\DateTimeInterface::ATOM),
            'next_review_at' => $nextReview->format(\DateTimeInterface::ATOM),
            'review_count' => ((int) ($card['review_count'] ?? 0)) + 1,
        ]);
    }

    public function previewRatings(array $card, ?DateTimeImmutable $now = null): array
    {
        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = $now ?? new DateTimeImmutable('now', $tz);

        $previews = [];
        foreach (self::RATINGS as $rating) {
            $simulated = $this->review($card, $rating, $now);
            $days = (int) $simulated['interval_days'];
            $nextDt = new DateTimeImmutable($simulated['next_review_at']);
            $previews[$rating] = [
                'interval_days' => $days,
                'label' => $days === 0 ? '10 phút' : format_interval_vi($days),
                'next_date' => $nextDt->format('d/m/Y'),
                'ease_factor' => $simulated['ease_factor'],
            ];
        }
        return $previews;
    }

    public function isDue(array $card, ?DateTimeImmutable $now = null): bool
    {
        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
        $now = $now ?? new DateTimeImmutable('now', $tz);
        $next = (string) ($card['next_review_at'] ?? '');
        if ($next === '') {
            return true;
        }
        try {
            $dueAt = new DateTimeImmutable($next);
            return $dueAt <= $now;
        } catch (\Throwable) {
            return true;
        }
    }
}

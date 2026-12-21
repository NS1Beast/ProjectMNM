<?php

declare(strict_types=1);

namespace App\Services;

final class AnswerMatcherService
{
    public function normalize(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        // Chuẩn hóa dấu nháy cong thành dấu nháy thẳng
        $text = str_replace(["\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}"], ["'", "'", '"', '"'], $text);
        // Loại bỏ dấu câu phổ biến nhưng giữ lại ký tự Unicode mọi ngôn ngữ (Latin, tiếng Việt, Hàn, Nhật, Trung, Ả Rập...)
        $text = preg_replace('/[^\p{L}\p{N}\s\']/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    /**
     * @param string[] $acceptedAnswers
     */
    public function matchesAccepted(string $userAnswer, array $acceptedAnswers): bool
    {
        $normUser = $this->normalize($userAnswer);
        if ($normUser === '') {
            return false;
        }
        foreach ($acceptedAnswers as $accepted) {
            if ($normUser === $this->normalize((string) $accepted)) {
                return true;
            }
        }
        return false;
    }

    /**
     * So khớp từng từ cho bài Dictation (LCS alignment): trả về danh sách token đúng / thiếu / sai.
     */
    public function diffWords(string $expected, string $actual): array
    {
        $expWords = array_values(array_filter(explode(' ', $this->normalize($expected)), static fn ($w) => $w !== ''));
        $actWords = array_values(array_filter(explode(' ', $this->normalize($actual)), static fn ($w) => $w !== ''));

        $n = count($expWords);
        $m = count($actWords);
        $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                if ($expWords[$i] === $actWords[$j]) {
                    $dp[$i][$j] = $dp[$i + 1][$j + 1] + 1;
                } else {
                    $dp[$i][$j] = max($dp[$i + 1][$j], $dp[$i][$j + 1]);
                }
            }
        }

        $tokens = [];
        $correctCount = 0;
        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($expWords[$i] === $actWords[$j]) {
                $tokens[] = ['word' => $expWords[$i], 'status' => 'correct'];
                $correctCount++;
                $i++;
                $j++;
            } elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]) {
                $tokens[] = ['word' => $expWords[$i], 'status' => 'missing'];
                $i++;
            } else {
                $tokens[] = ['word' => $actWords[$j], 'status' => 'wrong'];
                $j++;
            }
        }
        while ($i < $n) {
            $tokens[] = ['word' => $expWords[$i], 'status' => 'missing'];
            $i++;
        }
        while ($j < $m) {
            $tokens[] = ['word' => $actWords[$j], 'status' => 'wrong'];
            $j++;
        }

        $accuracy = $n > 0 ? (int) round(($correctCount / $n) * 100) : 0;

        return [
            'tokens' => $tokens,
            'correct_words' => $correctCount,
            'total_expected' => $n,
            'accuracy' => $accuracy,
        ];
    }
}

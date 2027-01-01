<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\RepositoryFactory;

final class PlacementService
{
    private const LEVEL_ORDER = [
        'TOPIK 1' => 1, 'TOPIK 2' => 2, 'TOPIK 3' => 3, 'TOPIK 4' => 4, 'TOPIK 5' => 5, 'TOPIK 6' => 6,
        'A1' => 1, 'A2' => 2, 'B1' => 3, 'B2' => 4, 'C1' => 5, 'C2' => 6,
    ];

    /**
     * Xây dựng bộ câu hỏi kiểm tra trình độ đầu vào trực tiếp từ ngân hàng câu hỏi (exercises) trong CSDL,
     * phân bổ cân đối theo cấp độ CEFR thay vì mảng câu hỏi hardcode.
     */
    public function questions(int $maxPerLevel = 2): array
    {
        $currRepo = RepositoryFactory::curriculum();
        $exercises = ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository)
            ? $currRepo->exercisesForPlacement()
            : $currRepo->allExercises();
        $candidates = [];

        foreach ($exercises as $ex) {
            $mapped = $this->mapExerciseToPlacementQuestion($ex);
            if ($mapped !== null) {
                $candidates[] = $mapped;
            }
        }

        usort($candidates, static function (array $a, array $b): int {
            $rankA = self::LEVEL_ORDER[$a['cefr']] ?? 1;
            $rankB = self::LEVEL_ORDER[$b['cefr']] ?? 1;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return ($a['order_index'] <=> $b['order_index']) ?: strcmp($a['id'], $b['id']);
        });

        $selected = [];
        $countByLevel = [];
        foreach ($candidates as $item) {
            $lvl = $item['cefr'];
            $countByLevel[$lvl] = ($countByLevel[$lvl] ?? 0) + 1;
            if ($countByLevel[$lvl] <= $maxPerLevel) {
                unset($item['order_index']);
                $selected[] = $item;
            }
        }

        return $selected;
    }

    public function evaluate(string $userId, array $submittedAnswers): array
    {
        $questions = $this->questions();
        $correct = 0;
        $rawPoints = 0;
        $maxPoints = 0;
        $highestQuestionLevel = 'TOPIK 1';
        $details = [];

        foreach ($questions as $q) {
            $maxPoints += (int) $q['points'];
            if ((self::LEVEL_ORDER[$q['cefr']] ?? 1) > (self::LEVEL_ORDER[$highestQuestionLevel] ?? 1)) {
                $highestQuestionLevel = (string) $q['cefr'];
            }

            $ans = isset($submittedAnswers[$q['id']]) ? (int) $submittedAnswers[$q['id']] : -1;
            $isCorrect = $ans === (int) $q['correct_index'];
            if ($isCorrect) {
                $correct++;
                $rawPoints += (int) $q['points'];
            }

            $details[] = [
                'id' => $q['id'],
                'cefr' => $q['cefr'],
                'prompt' => $q['prompt'],
                'selected' => $ans,
                'correct_index' => $q['correct_index'],
                'correct_text' => $q['options'][$q['correct_index']] ?? '',
                'is_correct' => $isCorrect,
                'explanation' => $q['explanation'],
            ];
        }

        // Quy đổi điểm dựa trên thang điểm cấu hình cefr_scale tương ứng bậc cao nhất của đề kiểm tra
        $scale = app_config('cefr_scale', []);
        $minFloor = (int) ($scale[0]['min'] ?? 0);
        $maxCeiling = 120;
        foreach ($scale as $band) {
            if (($band['level'] ?? '') === $highestQuestionLevel) {
                $maxCeiling = (int) round(((int) $band['min'] + (int) $band['max']) / 2);
                break;
            }
        }

        $ratio = $maxPoints > 0 ? ($rawPoints / $maxPoints) : 0.0;
        $cefrScore = (int) max($minFloor, min($maxCeiling, round($ratio * $maxCeiling)));
        $band = cefr_from_score($cefrScore);
        $assignedLevel = (string) $band['level'];

        // Cập nhật hồ sơ người dùng & mở khóa bài đầu tiên của từng Chương tương ứng trình độ (tránh bắn hàng trăm request tuần tự)
        $targetRank = self::LEVEL_ORDER[$assignedLevel] ?? 1;
        $currRepo = RepositoryFactory::curriculum();
        $learnRepo = RepositoryFactory::learning();
        $unlockedUnitTitles = [];
        $unlockedChapters = [];
        $existingProgress = $learnRepo->progressForUser($userId);
        $progressByLesson = [];
        foreach ($existingProgress as $prog) {
            $progressByLesson[(string) ($prog['lesson_id'] ?? '')] = $prog;
        }

        foreach ($currRepo->allUnits() as $unit) {
            $unitRank = self::LEVEL_ORDER[$unit['cefr_level'] ?? 'TOPIK 1'] ?? 1;
            if ($unitRank <= $targetRank) {
                $chapterNum = (int) ceil(max(1, (int) ($unit['order_index'] ?? 1)) / 10);
                if (!isset($unlockedChapters[$chapterNum])) {
                    $unlockedChapters[$chapterNum] = true;
                    $unlockedUnitTitles[] = $unit['title'];
                    $unitLessons = $currRepo->lessonsByUnit($unit['id']);
                    if (!empty($unitLessons[0]['id'])) {
                        $lid = (string) $unitLessons[0]['id'];
                        $existing = $progressByLesson[$lid] ?? null;
                        if ($existing === null) {
                            $learnRepo->upsertLessonProgress($userId, $lid, [
                                'status' => 'unlocked',
                                'best_accuracy' => 0,
                            ]);
                        }
                    }
                }
            }
        }

        RepositoryFactory::users()->update($userId, [
            'cefr_level' => $assignedLevel,
            'cefr_score' => $cefrScore,
            'placement_completed' => true,
        ]);

        return [
            'correct' => $correct,
            'total' => count($questions),
            'cefr_score' => $cefrScore,
            'cefr_level' => $assignedLevel,
            'cefr_label' => $band['label'],
            'unlocked_units' => $unlockedUnitTitles,
            'details' => $details,
        ];
    }

    private function mapExerciseToPlacementQuestion(array $ex): ?array
    {
        $type = (string) ($ex['type'] ?? '');
        $payload = is_array($ex['payload'] ?? null) ? $ex['payload'] : [];
        $cefr = strtoupper((string) ($ex['cefr_level'] ?? 'TOPIK 1'));
        $points = $this->pointsForLevel($cefr);

        if ($type === 'mcq') {
            $options = array_values(array_map('strval', is_array($payload['options'] ?? null) ? $payload['options'] : []));
            $correctIdx = (int) ($payload['correct_index'] ?? 0);
            if (count($options) < 2 || !isset($options[$correctIdx])) {
                return null;
            }
            return [
                'id' => (string) $ex['id'],
                'cefr' => $cefr,
                'points' => $points,
                'order_index' => (int) ($ex['order_index'] ?? 1),
                'prompt' => (string) ($ex['prompt'] ?? ''),
                'options' => $options,
                'correct_index' => $correctIdx,
                'explanation' => (string) ($payload['explanation'] ?? ''),
            ];
        }

        if ($type === 'fill_blank') {
            $choices = array_values(array_map('strval', is_array($payload['choices'] ?? null) ? $payload['choices'] : []));
            $accepted = is_array($payload['accepted_answers'] ?? null) ? $payload['accepted_answers'] : [];
            $firstAccepted = isset($accepted[0]) ? trim((string) $accepted[0]) : '';
            if (count($choices) < 2 || $firstAccepted === '') {
                return null;
            }
            $correctIdx = null;
            foreach ($choices as $idx => $choice) {
                if (strcasecmp(trim($choice), $firstAccepted) === 0) {
                    $correctIdx = $idx;
                    break;
                }
            }
            if ($correctIdx === null) {
                return null;
            }

            $before = trim((string) ($payload['sentence_before'] ?? ''));
            $after = trim((string) ($payload['sentence_after'] ?? ''));
            $sentence = trim($before . ' ___ ' . $after);
            $basePrompt = rtrim(trim((string) ($ex['prompt'] ?? 'Điền từ đúng:')), ':');

            return [
                'id' => (string) $ex['id'],
                'cefr' => $cefr,
                'points' => $points,
                'order_index' => (int) ($ex['order_index'] ?? 1),
                'prompt' => $basePrompt . ': "' . $sentence . '"',
                'options' => $choices,
                'correct_index' => $correctIdx,
                'explanation' => (string) ($payload['explanation'] ?? ''),
            ];
        }

        return null;
    }

    private function pointsForLevel(string $cefr): int
    {
        $rank = self::LEVEL_ORDER[$cefr] ?? 1;
        return 10 + ($rank * 2);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\AnswerMatcherService;
use App\Services\GamificationService;

final class LessonController
{
    public function play(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $socialRepo = RepositoryFactory::social();

        $lesson = $currRepo->findLesson($params['id'] ?? '');
        if ($lesson === null) {
            Response::redirect('/learn', 'error', 'Không tìm thấy bài học.');
        }

        $unit = $currRepo->findUnit((string) $lesson['unit_id']);
        if ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository) {
            $currRepo->warmLessonPlay((string) $lesson['id'], (string) ($lesson['unit_id'] ?? ''));
        }
        $exercises = $currRepo->exercisesByLesson($lesson['id']);
        $mode = (string) $request->query('mode', 'standard');

        // Đính kèm bình luận & thông tin ngữ pháp cho từng câu hỏi
        $grammarBySlug = [];
        foreach ($currRepo->allGrammarRules() as $gr) {
            $grammarBySlug[$gr['slug']] = ['slug' => $gr['slug'], 'title' => $gr['title']];
        }

        $commentsByEx = ($socialRepo instanceof \App\Repositories\Supabase\SupabaseSocialRepository)
            ? $socialRepo->commentsGroupedByExercises(array_column($exercises, 'id'))
            : null;

        foreach ($exercises as &$ex) {
            $ex['comments'] = $commentsByEx !== null
                ? ($commentsByEx[$ex['id']] ?? [])
                : $socialRepo->commentsForExercise($ex['id']);
            $ex['grammar_links'] = [];
            foreach (($ex['grammar_tags'] ?? []) as $slug) {
                if (isset($grammarBySlug[$slug])) {
                    $ex['grammar_links'][] = $grammarBySlug[$slug];
                }
            }
        }
        unset($ex);

        Response::view('lesson/player', [
            'pageTitle' => ($mode === 'legendary' ? 'Thử thách Huyền thoại: ' : '') . $lesson['title'],
            'currentPath' => '/learn',
            'user' => $user,
            'unit' => $unit,
            'lesson' => $lesson,
            'mode' => $mode,
            'exercises' => $exercises,
            'extraScripts' => ['lesson-player.js'],
        ], 'fullscreen');
    }

    public function checkAnswer(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $exerciseId = trim((string) $request->input('exercise_id', ''));
        $submitted = $request->input('answer', '');

        $ex = RepositoryFactory::curriculum()->findExercise($exerciseId);
        if ($ex === null) {
            Response::json(['ok' => false, 'error' => 'Không tìm thấy câu hỏi'], 404);
            return;
        }

        $matcher = new AnswerMatcherService();
        $payload = $ex['payload'] ?? [];
        $type = (string) ($ex['type'] ?? 'mcq');
        $isCorrect = false;
        $correctDisplay = '';

        if ($type === 'mcq' || $type === 'listen_select') {
            $correctIdx = (int) ($payload['correct_index'] ?? 0);
            $isCorrect = ((int) $submitted) === $correctIdx;
            $correctDisplay = (string) ($payload['options'][$correctIdx] ?? '');
        } else {
            $accepted = is_array($payload['accepted_answers'] ?? null) ? $payload['accepted_answers'] : [];
            $isCorrect = $matcher->matchesAccepted((string) $submitted, $accepted);
            $correctDisplay = (string) ($accepted[0] ?? ($payload['expected_sentence'] ?? ''));
        }

        if (!$isCorrect) {
            RepositoryFactory::learning()->recordMistake($user['id'], $exerciseId, is_scalar($submitted) ? (string) $submitted : '');
        }

        Response::json([
            'ok' => true,
            'is_correct' => $isCorrect,
            'correct_answer' => $correctDisplay,
            'explanation' => (string) ($payload['explanation'] ?? ''),
        ]);
    }

    public function complete(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $lessonId = (string) ($params['id'] ?? '');
        $mode = (string) $request->input('mode', 'standard');
        $correctCount = max(0, (int) $request->input('correct_count', 0));
        $totalCount = max(1, (int) $request->input('total_count', 1));
        $elapsedSeconds = max(10, (int) $request->input('elapsed_seconds', 60));

        $accuracy = (int) round(($correctCount / $totalCount) * 100);
        $currRepo = RepositoryFactory::curriculum();
        $learnRepo = RepositoryFactory::learning();
        $lesson = $currRepo->findLesson($lessonId);

        if ($lesson === null) {
            Response::json(['ok' => false, 'error' => 'Bài học không tồn tại'], 404);
            return;
        }

        $isLegendary = $mode === 'legendary' && $accuracy >= 80;
        $newStatus = $isLegendary ? 'legendary' : 'completed';

        $existingProgress = $learnRepo->progressForUser($user['id']);
        $prevBest = 0;
        $prevAttempts = 0;
        $alreadyLegendary = false;
        foreach ($existingProgress as $p) {
            if (($p['lesson_id'] ?? '') === $lessonId) {
                $prevBest = (int) ($p['best_accuracy'] ?? 0);
                $prevAttempts = (int) ($p['attempts'] ?? 0);
                $alreadyLegendary = !empty($p['legendary_completed']);
            }
        }

        $learnRepo->upsertLessonProgress($user['id'], $lessonId, [
            'status' => ($alreadyLegendary || $isLegendary) ? 'legendary' : $newStatus,
            'best_accuracy' => max($prevBest, $accuracy),
            'attempts' => $prevAttempts + 1,
            'legendary_completed' => $alreadyLegendary || $isLegendary,
        ]);

        // Mở khóa bài học kế tiếp trên lộ trình
        $allLessons = $currRepo->allLessons();
        foreach ($allLessons as $idx => $item) {
            if ($item['id'] === $lessonId && isset($allLessons[$idx + 1])) {
                $nextId = $allLessons[$idx + 1]['id'];
                $nextHasProg = false;
                foreach ($existingProgress as $p) {
                    if (($p['lesson_id'] ?? '') === $nextId) {
                        $nextHasProg = true;
                        break;
                    }
                }
                if (!$nextHasProg) {
                    $learnRepo->upsertLessonProgress($user['id'], $nextId, ['status' => 'unlocked']);
                }
                break;
            }
        }

        $baseXp = (int) ($lesson['xp_reward'] ?? 25);
        if ($isLegendary) {
            $baseXp += 20;
        }
        $studyMinutes = max(1, (int) ceil($elapsedSeconds / 60));

        $gamification = new GamificationService();
        $reward = $gamification->recordActivity($user['id'], $baseXp, $studyMinutes, 0, $accuracy, 'grammar');

        Response::json([
            'ok' => true,
            'accuracy' => $accuracy,
            'xp_earned' => $reward['xp_earned'] ?? $baseXp,
            'boosted' => $reward['boosted'] ?? false,
            'study_minutes' => $studyMinutes,
            'is_legendary' => $isLegendary,
            'awarded_freeze' => $reward['awarded_freeze'] ?? false,
            'cefr_level' => $reward['cefr_level'] ?? ($user['cefr_level'] ?? 'A1'),
            'cefr_score' => $reward['cefr_score'] ?? ($user['cefr_score'] ?? 20),
        ]);
    }

    public function addComment(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $exerciseId = trim((string) $request->input('exercise_id', ''));
        $parentId = trim((string) $request->input('parent_id', ''));
        $body = trim((string) $request->input('body', ''));

        if ($exerciseId === '' || $body === '') {
            Response::json(['ok' => false, 'error' => 'Vui lòng nhập nội dung bình luận.'], 422);
            return;
        }

        $suitEmoji = avatar_emoji_for_suit((string) ($user['avatar_suit_id'] ?? 'starter-owl'));

        $comment = RepositoryFactory::social()->addComment([
            'id' => id_generate('cmt'),
            'exercise_id' => $exerciseId,
            'parent_id' => $parentId !== '' ? $parentId : null,
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'user_avatar' => $suitEmoji,
            'body' => $body,
            'created_at' => now_iso(),
        ]);

        Response::json(['ok' => true, 'comment' => $comment]);
    }

    public function reportError(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $exerciseId = trim((string) $request->input('exercise_id', ''));
        $reason = trim((string) $request->input('reason', 'Đáp án của tôi cũng hợp lệ'));
        $detail = trim((string) $request->input('detail', ''));

        if ($exerciseId === '' || $detail === '') {
            Response::json(['ok' => false, 'error' => 'Vui lòng mô tả chi tiết lỗi đáp án.'], 422);
            return;
        }

        $report = RepositoryFactory::social()->addErrorReport([
            'id' => id_generate('rep'),
            'exercise_id' => $exerciseId,
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'reason' => $reason,
            'detail' => $detail,
            'status' => 'open',
            'admin_note' => '',
            'created_at' => now_iso(),
        ]);

        Response::json(['ok' => true, 'report' => $report]);
    }
}

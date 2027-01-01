<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;

final class LearnController
{
    public function index(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $learnRepo = RepositoryFactory::learning();

        if ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository) {
            $currRepo->warmCurriculum($user['id'], true);
        }

        $sections = require app_base_dir() . '/config/curriculum_sections.php';
        $allUnits = $currRepo->allUnits();
        $allLessons = $currRepo->allLessons();
        $progressRows = $learnRepo->progressForUser($user['id']);

        $progressMap = [];
        foreach ($progressRows as $p) {
            $progressMap[(string) $p['lesson_id']] = $p;
        }

        // Nhóm bài học theo unit_id trong 1 vòng lặp O(N)
        $lessonsByUnit = [];
        foreach ($allLessons as $lesson) {
            $uid = (string) ($lesson['unit_id'] ?? '');
            $lessonsByUnit[$uid][] = $lesson;
        }

        $freeUnlock = !empty($user['free_unlock_mode']);

        // Gắn trạng thái cho toàn bộ 100 chủ đề × 5 bài học để tính tiến độ chính xác cho cả 10 Chương
        $unitsByChapter = [];
        $chapterStats = [];
        $firstActiveChapter = 1;
        $foundActiveLesson = false;

        foreach ($sections as $sec) {
            $cNum = (int) $sec['chapter'];
            $chapterStats[$cNum] = [
                'meta' => $sec,
                'completed' => 0,
                'total' => 0,
                'units_count' => 0,
            ];
            $unitsByChapter[$cNum] = [];
        }

        foreach ($allUnits as $unit) {
            $orderIdx = max(1, (int) ($unit['order_index'] ?? 1));
            $chNum = min(10, max(1, (int) ceil($orderIdx / 10)));
            $qPerLesson = (int) ($chapterStats[$chNum]['meta']['questions_per_lesson'] ?? 5);

            $rawLessons = $lessonsByUnit[(string) $unit['id']] ?? [];
            $unitLessons = [];
            $unitCompleted = 0;

            foreach ($rawLessons as $idx => $lesson) {
                $p = $progressMap[(string) $lesson['id']] ?? null;
                $status = (string) ($p['status'] ?? 'locked');

                if ($status === 'locked' && ($freeUnlock || ($orderIdx === 1 && $idx === 0))) {
                    $status = 'unlocked';
                }
                if ($status === 'unlocked' && !$foundActiveLesson) {
                    $foundActiveLesson = true;
                    $firstActiveChapter = $chNum;
                }
                if ($status === 'completed' || $status === 'legendary') {
                    $unitCompleted++;
                }

                $lesson['status'] = $status;
                $lesson['best_accuracy'] = (int) ($p['best_accuracy'] ?? 0);
                $lesson['exercise_count'] = $qPerLesson;
                $unitLessons[] = $lesson;
            }

            $unit['chapter'] = $chNum;
            $unit['topic_index_in_chapter'] = (($orderIdx - 1) % 10) + 1;
            $unit['completed_count'] = $unitCompleted;
            $unit['total_count'] = count($unitLessons);
            $unit['lessons'] = $unitLessons;

            $unitsByChapter[$chNum][] = $unit;
            $chapterStats[$chNum]['units_count']++;
            $chapterStats[$chNum]['completed'] += $unitCompleted;
            $chapterStats[$chNum]['total'] += count($unitLessons);
        }

        // Chọn Chương hiện tại (?chapter=1..10), mặc định nhảy thẳng tới chương học viên đang học dở
        $requestedChapter = (int) $request->query('chapter', 0);
        $activeChapter = ($requestedChapter >= 1 && $requestedChapter <= 10)
            ? $requestedChapter
            : $firstActiveChapter;

        $activeChapterMeta = $chapterStats[$activeChapter]['meta'] ?? $sections[0];
        $activeUnits = $unitsByChapter[$activeChapter] ?? [];

        Response::view('learn/path', [
            'pageTitle' => 'Lộ trình Tiếng Hàn — Chương ' . $activeChapter,
            'currentPath' => '/learn',
            'user' => $user,
            'chapters' => $chapterStats,
            'activeChapter' => $activeChapter,
            'activeChapterMeta' => $activeChapterMeta,
            'units' => $activeUnits,
            'freeUnlock' => $freeUnlock,
            'totalUnitsAll' => count($allUnits),
            'totalLessonsAll' => count($allLessons),
        ]);
    }

    public function toggleFreeUnlock(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $next = empty($user['free_unlock_mode']);
        $chapter = max(1, min(10, (int) $request->input('chapter', 1)));
        RepositoryFactory::users()->update($user['id'], ['free_unlock_mode' => $next]);
        Response::redirect('/learn?chapter=' . $chapter, 'success', $next
            ? 'Đã bật chế độ Mở khóa tự do — bạn có thể học bất kỳ bài nào trong cả 10 Chương!'
            : 'Đã quay lại chế độ lộ trình tuần tự theo tiến độ.');
    }

    public function guidebook(Request $request, array $params): void
    {
        Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $unit = $currRepo->findUnit($params['id'] ?? '');
        if ($unit === null) {
            Response::redirect('/learn', 'error', 'Không tìm thấy chủ đề học.');
        }

        $grammarRules = [];
        foreach (($unit['grammar_slugs'] ?? []) as $slug) {
            $rule = $currRepo->findGrammarBySlug((string) $slug);
            if ($rule !== null) {
                $grammarRules[] = $rule;
            }
        }

        Response::view('learn/guidebook', [
            'pageTitle' => 'Sổ tay chủ đề: ' . $unit['title'],
            'currentPath' => '/learn',
            'unit' => $unit,
            'lessons' => $currRepo->lessonsByUnit($unit['id']),
            'grammarRules' => $grammarRules,
        ]);
    }
}

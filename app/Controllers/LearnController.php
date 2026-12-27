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
            $currRepo->warmCurriculum($user['id']);
        }
        $units = $currRepo->allUnits();
        $progressRows = $learnRepo->progressForUser($user['id']);
        $progressMap = [];
        foreach ($progressRows as $p) {
            $progressMap[$p['lesson_id']] = $p;
        }

        $freeUnlock = !empty($user['free_unlock_mode']);
        $enrichedUnits = [];
        $foundFirstOpen = false;

        foreach ($units as $unit) {
            $lessons = $currRepo->lessonsByUnit($unit['id']);
            $unitLessons = [];
            foreach ($lessons as $idx => $lesson) {
                $p = $progressMap[$lesson['id']] ?? null;
                $status = $p['status'] ?? 'locked';
                if ($status === 'locked' && ($freeUnlock || (!$foundFirstOpen && $unit['order_index'] === 1 && $idx === 0))) {
                    $status = 'unlocked';
                }
                if (in_array($status, ['unlocked', 'completed', 'legendary'], true)) {
                    $foundFirstOpen = true;
                }
                $lesson['status'] = $status;
                $lesson['best_accuracy'] = (int) ($p['best_accuracy'] ?? 0);
                $lesson['exercise_count'] = count($currRepo->exercisesByLesson($lesson['id']));
                $unitLessons[] = $lesson;
            }
            $unit['lessons'] = $unitLessons;
            $enrichedUnits[] = $unit;
        }

        Response::view('learn/path', [
            'pageTitle' => 'Lộ trình học tập',
            'currentPath' => '/learn',
            'user' => $user,
            'units' => $enrichedUnits,
            'freeUnlock' => $freeUnlock,
        ]);
    }

    public function toggleFreeUnlock(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $next = empty($user['free_unlock_mode']);
        RepositoryFactory::users()->update($user['id'], ['free_unlock_mode' => $next]);
        Response::redirect('/learn', 'success', $next
            ? 'Đã bật chế độ Mở khóa chủ đề tự do — bạn có thể học bất kỳ chặng nào!'
            : 'Đã quay lại chế độ lộ trình tuần tự theo tiến độ.');
    }

    public function guidebook(Request $request, array $params): void
    {
        Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $unit = $currRepo->findUnit($params['id'] ?? '');
        if ($unit === null) {
            Response::redirect('/learn', 'error', 'Không tìm thấy chặng học.');
        }

        $grammarRules = [];
        foreach (($unit['grammar_slugs'] ?? []) as $slug) {
            $rule = $currRepo->findGrammarBySlug((string) $slug);
            if ($rule !== null) {
                $grammarRules[] = $rule;
            }
        }

        Response::view('learn/guidebook', [
            'pageTitle' => 'Sổ tay chặng học: ' . $unit['title'],
            'currentPath' => '/learn',
            'unit' => $unit,
            'lessons' => $currRepo->lessonsByUnit($unit['id']),
            'grammarRules' => $grammarRules,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;

final class GrammarController
{
    public function index(Request $request, array $params): void
    {
        Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $level = strtoupper(trim((string) $request->query('level', '')));
        $rules = $currRepo->allGrammarRules();
        if ($level !== '' && in_array($level, ['A1', 'A2', 'B1', 'B2'], true)) {
            $rules = array_values(array_filter($rules, static fn ($r) => ($r['cefr_level'] ?? '') === $level));
        }

        foreach ($rules as &$rule) {
            $rule['linked_exercises_count'] = count($currRepo->exercisesByGrammar((string) $rule['slug']));
        }
        unset($rule);

        Response::view('grammar/index', [
            'pageTitle' => 'Thư viện Ngữ pháp tiếng Việt',
            'currentPath' => '/grammar',
            'rules' => $rules,
            'activeLevel' => $level,
        ]);
    }

    public function show(Request $request, array $params): void
    {
        Auth::requireAuth();
        $currRepo = RepositoryFactory::curriculum();
        $rule = $currRepo->findGrammarBySlug((string) ($params['slug'] ?? ''));
        if ($rule === null) {
            Response::redirect('/grammar', 'error', 'Không tìm thấy bài ngữ pháp.');
        }

        $linkedExercises = $currRepo->exercisesByGrammar((string) $rule['slug']);
        $lessonsMap = [];
        foreach ($currRepo->allLessons() as $l) {
            $lessonsMap[$l['id']] = $l;
        }

        Response::view('grammar/show', [
            'pageTitle' => $rule['title'],
            'currentPath' => '/grammar',
            'rule' => $rule,
            'linkedExercises' => $linkedExercises,
            'lessonsMap' => $lessonsMap,
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\CsvService;

final class AdminController
{
    public function dashboard(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $currRepo = RepositoryFactory::curriculum();
        $ctxRepo = RepositoryFactory::context();
        $socialRepo = RepositoryFactory::social();
        $userRepo = RepositoryFactory::users();

        if ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository) {
            $bundle = $currRepo->warmAdminDashboard();
            $learnersCount = (int) ($bundle['learners'] ?? 0);
            $hardestExercises = (array) ($bundle['hardest'] ?? []);
            $reports = (array) ($bundle['reports'] ?? []);
            $exerciseCount = $currRepo->countExercises();
        } else {
            $exercises = $currRepo->allExercises();
            $exerciseCount = count($exercises);
            usort($exercises, static fn ($a, $b) => ((int) ($b['wrong_rate'] ?? 0)) <=> ((int) ($a['wrong_rate'] ?? 0)));
            $hardestExercises = array_slice($exercises, 0, 5);
            $reports = $socialRepo->allErrorReports();
            $learnersCount = count($userRepo->all());
        }

        $openReports = count(array_filter($reports, static fn ($r) => ($r['status'] ?? 'open') === 'open'));

        Response::view('admin/dashboard', [
            'pageTitle' => 'Quản trị hệ thống — Tổng quan',
            'currentPath' => '/admin',
            'kpis' => [
                'learners' => $learnersCount,
                'units' => count($currRepo->allUnits()),
                'lessons' => count($currRepo->allLessons()),
                'exercises' => $exerciseCount,
                'grammar' => count($currRepo->allGrammarRules()),
                'context' => count($ctxRepo->allStories()) + count($ctxRepo->allRadioEpisodes()) + count($ctxRepo->allAdventures()),
                'open_reports' => $openReports,
            ],
            'hardestExercises' => $hardestExercises,
            'reports' => $reports,
        ]);
    }

    public function updateReport(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $id = (string) ($params['id'] ?? '');
        $status = (string) $request->input('status', 'resolved');
        if (!in_array($status, ['open', 'resolved'], true)) {
            $status = 'resolved';
        }
        $note = trim((string) $request->input('admin_note', ''));

        RepositoryFactory::social()->updateErrorReport($id, [
            'status' => $status,
            'admin_note' => $note,
            'updated_at' => now_iso(),
        ]);

        $statusLabel = $status === 'resolved' ? 'Đã xử lý' : 'Đang mở';
        Response::redirect('/admin', 'success', 'Đã cập nhật trạng thái báo lỗi (' . $statusLabel . ').');
    }

    public function content(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $section = (string) $request->query('section', 'units');
        $currRepo = RepositoryFactory::curriculum();
        $ctxRepo = RepositoryFactory::context();

        if ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository) {
            $currRepo->warmAdminDashboard();
        }
        $lessons = $currRepo->allLessons();
        $lessonFilter = trim((string) $request->query('lesson_id', ''));
        if ($lessonFilter === '' && !empty($lessons[0]['id'])) {
            $lessonFilter = (string) $lessons[0]['id'];
        }
        $exercises = ($section === 'exercises' && $lessonFilter !== '')
            ? $currRepo->exercisesByLesson($lessonFilter)
            : [];

        Response::view('admin/content', [
            'pageTitle' => 'Quản trị hệ thống — Quản lý nội dung',
            'currentPath' => '/admin',
            'section' => $section,
            'lessonFilter' => $lessonFilter,
            'units' => $currRepo->allUnits(),
            'lessons' => $lessons,
            'exercises' => $exercises,
            'grammarRules' => $currRepo->allGrammarRules(),
            'stories' => $ctxRepo->allStories(),
            'radios' => $ctxRepo->allRadioEpisodes(),
            'adventures' => $ctxRepo->allAdventures(),
            'extraScripts' => ['admin.js'],
        ]);
    }

    public function saveContent(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $section = (string) $request->input('section', 'units');
        $id = trim((string) $request->input('id', ''));
        $currRepo = RepositoryFactory::curriculum();
        $ctxRepo = RepositoryFactory::context();

        if ($section === 'units') {
            $data = [
                'title' => trim((string) $request->input('title', 'Chặng học mới')),
                'subtitle' => trim((string) $request->input('subtitle', '')),
                'cefr_level' => strtoupper(trim((string) $request->input('cefr_level', 'TOPIK 1'))),
                'niche_tag' => trim((string) $request->input('niche_tag', 'daily_life')),
                'color' => trim((string) $request->input('color', 'emerald')),
                'emoji' => trim((string) $request->input('emoji', '📘')),
                'order_index' => max(1, (int) $request->input('order_index', count($currRepo->allUnits()) + 1)),
                'guidebook_summary' => trim((string) $request->input('guidebook_summary', '')),
            ];
            if ($id !== '') {
                $currRepo->updateUnit($id, $data);
            } else {
                $data['id'] = id_generate('unit');
                $data['key_phrases'] = [];
                $data['grammar_slugs'] = [];
                $data['created_at'] = now_iso();
                $currRepo->createUnit($data);
            }
        } elseif ($section === 'lessons') {
            $data = [
                'unit_id' => trim((string) $request->input('unit_id', 'unit-01')),
                'title' => trim((string) $request->input('title', 'Bài học mới')),
                'subtitle' => trim((string) $request->input('subtitle', '')),
                'cefr_level' => strtoupper(trim((string) $request->input('cefr_level', 'TOPIK 1'))),
                'xp_reward' => max(10, (int) $request->input('xp_reward', 25)),
                'estimated_minutes' => max(1, (int) $request->input('estimated_minutes', 4)),
                'order_index' => max(1, (int) $request->input('order_index', count($currRepo->allLessons()) + 1)),
                'icon' => trim((string) $request->input('icon', '⭐')),
            ];
            if ($id !== '') {
                $currRepo->updateLesson($id, $data);
            } else {
                $data['id'] = id_generate('les');
                $data['created_at'] = now_iso();
                $currRepo->createLesson($data);
            }
        } elseif ($section === 'exercises') {
            $payloadRaw = trim((string) $request->input('payload_json', '{}'));
            $payload = json_decode($payloadRaw, true);
            if (!is_array($payload)) {
                Response::redirect('/admin/content?section=exercises', 'error', 'JSON payload không hợp lệ. Vui lòng kiểm tra dấu ngoặc kép/dấu phẩy.');
            }
            $tags = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('grammar_tags', '')))));
            $data = [
                'lesson_id' => trim((string) $request->input('lesson_id', 'les-01')),
                'type' => trim((string) $request->input('type', 'mcq')),
                'cefr_level' => strtoupper(trim((string) $request->input('cefr_level', 'TOPIK 1'))),
                'prompt' => trim((string) $request->input('prompt', 'Câu hỏi mới')),
                'audio_url' => trim((string) $request->input('audio_url', '')),
                'grammar_tags' => $tags,
                'payload' => $payload,
                'order_index' => max(1, (int) $request->input('order_index', ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository ? $currRepo->countExercises() : count($currRepo->allExercises())) + 1)),
            ];
            if ($id !== '') {
                $currRepo->updateExercise($id, $data);
            } else {
                $data['id'] = id_generate('ex');
                $data['wrong_rate'] = 0;
                $data['created_at'] = now_iso();
                $currRepo->createExercise($data);
            }
        } elseif ($section === 'grammar') {
            $mistakes = array_values(array_filter(array_map('trim', explode("\n", (string) $request->input('vietnamese_common_mistakes', '')))));
            $slug = trim((string) $request->input('slug', ''));
            if ($slug === '') {
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', trim((string) $request->input('title', 'grammar-rule'))) ?? 'rule');
            }
            $data = [
                'slug' => $slug,
                'title' => trim((string) $request->input('title', 'Ngữ pháp mới')),
                'cefr_level' => strtoupper(trim((string) $request->input('cefr_level', 'TOPIK 1'))),
                'summary' => trim((string) $request->input('summary', '')),
                'formula' => trim((string) $request->input('formula', '')),
                'vietnamese_common_mistakes' => $mistakes,
            ];
            if ($id !== '') {
                $currRepo->updateGrammarRule($id, $data);
            } else {
                $data['id'] = id_generate('gr');
                $data['examples'] = [];
                $data['created_at'] = now_iso();
                $currRepo->createGrammarRule($data);
            }
        } elseif (in_array($section, ['stories', 'radios', 'adventures'], true)) {
            $payloadRaw = trim((string) $request->input('payload_json', '{}'));
            $decoded = json_decode($payloadRaw, true);
            if (!is_array($decoded)) {
                Response::redirect('/admin/content?section=' . $section, 'error', 'JSON cấu trúc nội dung ngữ cảnh không hợp lệ.');
            }
            $decoded['title'] = trim((string) $request->input('title', (string) ($decoded['title'] ?? 'Nội dung mới')));
            $decoded['cefr_level'] = strtoupper(trim((string) $request->input('cefr_level', (string) ($decoded['cefr_level'] ?? 'TOPIK 2'))));

            if ($section === 'stories') {
                if ($id !== '') {
                    $ctxRepo->updateStory($id, $decoded);
                } else {
                    $decoded['id'] = id_generate('story');
                    $decoded['emoji'] = $decoded['emoji'] ?? '📖';
                    $ctxRepo->createStory($decoded);
                }
            } elseif ($section === 'radios') {
                if ($id !== '') {
                    $ctxRepo->updateRadioEpisode($id, $decoded);
                } else {
                    $decoded['id'] = id_generate('radio');
                    $ctxRepo->createRadioEpisode($decoded);
                }
            } else {
                if ($id !== '') {
                    $ctxRepo->updateAdventure($id, $decoded);
                } else {
                    $decoded['id'] = id_generate('adv');
                    $decoded['emoji'] = $decoded['emoji'] ?? '🧭';
                    $ctxRepo->createAdventure($decoded);
                }
            }
        }

        Response::redirect('/admin/content?section=' . urlencode($section), 'success', 'Đã lưu nội dung thành công!');
    }

    public function deleteContent(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $section = (string) $request->input('section', 'units');
        $id = (string) $request->input('id', '');
        $currRepo = RepositoryFactory::curriculum();
        $ctxRepo = RepositoryFactory::context();

        match ($section) {
            'units' => $currRepo->deleteUnit($id),
            'lessons' => $currRepo->deleteLesson($id),
            'exercises' => $currRepo->deleteExercise($id),
            'grammar' => $currRepo->deleteGrammarRule($id),
            'stories' => $ctxRepo->deleteStory($id),
            'radios' => $ctxRepo->deleteRadioEpisode($id),
            'adventures' => $ctxRepo->deleteAdventure($id),
            default => false,
        };

        Response::redirect('/admin/content?section=' . urlencode($section), 'success', 'Đã xóa mục nội dung.');
    }

    public function importView(Request $request, array $params): void
    {
        Auth::requireAdmin();
        Response::view('admin/import', [
            'pageTitle' => 'Quản trị hệ thống — Nhập dữ liệu CSV',
            'currentPath' => '/admin',
            'preview' => $_SESSION['_admin_csv_preview'] ?? null,
            'lessons' => RepositoryFactory::curriculum()->allLessons(),
        ]);
    }

    public function importPreviewOrCommit(Request $request, array $params): void
    {
        Auth::requireAdmin();
        $action = (string) $request->input('action', 'preview');
        $target = (string) $request->input('target', 'vocab'); // vocab | exercises

        if ($action === 'commit') {
            $preview = $_SESSION['_admin_csv_preview'] ?? null;
            if (!is_array($preview) || empty($preview['rows'])) {
                Response::redirect('/admin/import', 'error', 'Chưa có dữ liệu xem trước để lưu.');
            }
            $saved = 0;
            if (($preview['target'] ?? 'vocab') === 'vocab') {
                $learnRepo = RepositoryFactory::learning();
                foreach ($preview['rows'] as $row) {
                    if (empty($row['term']) || empty($row['meaning'])) {
                        continue;
                    }
                    $learnRepo->createSystemVocab([
                        'id' => id_generate('sv'),
                        'term' => $row['term'],
                        'reading' => $row['reading'] ?? '',
                        'part_of_speech' => $row['part_of_speech'] ?? 'danh từ',
                        'meaning' => $row['meaning'],
                        'cefr_level' => strtoupper($row['cefr_level'] ?? 'TOPIK 2'),
                        'example_sentence' => $row['example_sentence'] ?? '',
                        'example_translation' => $row['example_translation'] ?? '',
                        'weak_score' => max(0, min(100, (int) ($row['weak_score'] ?? 0))),
                        'audio_url' => '',
                        'tags' => array_values(array_filter(array_map('trim', explode(';', (string) ($row['tags'] ?? ''))))),
                    ]);
                    $saved++;
                }
            } else {
                $currRepo = RepositoryFactory::curriculum();
                foreach ($preview['rows'] as $row) {
                    if (empty($row['prompt'])) {
                        continue;
                    }
                    $options = array_values(array_filter(array_map('trim', explode('|', (string) ($row['options'] ?? '')))));
                    $currRepo->createExercise([
                        'id' => id_generate('ex'),
                        'lesson_id' => $row['lesson_id'] ?: 'les-001',
                        'order_index' => ($currRepo instanceof \App\Repositories\Supabase\SupabaseCurriculumRepository ? $currRepo->countExercises() : count($currRepo->allExercises())) + 1,
                        'type' => 'mcq',
                        'cefr_level' => strtoupper($row['cefr_level'] ?? 'TOPIK 1'),
                        'prompt' => $row['prompt'],
                        'grammar_tags' => [],
                        'audio_url' => '',
                        'payload' => [
                            'options' => $options ?: ['Phương án A', 'Phương án B'],
                            'correct_index' => (int) ($row['correct_index'] ?? 0),
                            'explanation' => $row['explanation'] ?? '',
                        ],
                        'wrong_rate' => 0,
                        'created_at' => now_iso(),
                    ]);
                    $saved++;
                }
            }
            unset($_SESSION['_admin_csv_preview']);
            Response::redirect('/admin/import', 'success', 'Đã nhập thành công ' . $saved . ' bản ghi vào kho dữ liệu!');
        }

        // Preview step
        $raw = '';
        $file = $request->file('csv_file');
        if ($file !== null && is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            $raw = (string) file_get_contents((string) $file['tmp_name']);
        } else {
            $raw = trim((string) $request->input('csv_text', ''));
        }

        if ($raw === '') {
            Response::redirect('/admin/import', 'error', 'Vui lòng tải lên file CSV hoặc dán dữ liệu để xem trước.');
        }

        $parsed = (new CsvService())->parse($raw);
        $_SESSION['_admin_csv_preview'] = [
            'target' => $target,
            'headers' => $parsed['headers'],
            'rows' => $parsed['rows'],
        ];
        Response::redirect('/admin/import', 'info', 'Đã phân tích ' . count($parsed['rows']) . ' dòng. Hãy kiểm tra bảng xem trước rồi bấm Xác nhận lưu.');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\CsvService;
use App\Services\GamificationService;
use App\Services\Sm2Service;

final class DeckController
{
    public function index(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $learnRepo = RepositoryFactory::learning();
        $sm2 = new Sm2Service();

        $tab = (string) $request->query('tab', 'decks');
        $langFilter = strtolower(trim((string) $request->query('lang', '')));
        $tagFilter = strtolower(trim((string) $request->query('tag', '')));
        $search = mb_strtolower(trim((string) $request->query('q', '')), 'UTF-8');

        if ($learnRepo instanceof \App\Repositories\Supabase\SupabaseLearningRepository) {
            $learnRepo->warmVocabPage($user['id']);
        } elseif ($deckRepo instanceof \App\Repositories\Supabase\SupabaseCustomDeckRepository) {
            $deckRepo->warmForUser($user['id']);
        }
        $allDecks = $deckRepo->decksForUser($user['id']);
        $allCards = $deckRepo->cardsForUser($user['id']);
        $cardCountsByDeck = [];
        foreach ($allCards as $card) {
            $dId = (string) ($card['deck_id'] ?? '');
            if ($dId !== '') {
                $cardCountsByDeck[$dId] = ($cardCountsByDeck[$dId] ?? 0) + 1;
            }
        }
        $allSrs = $learnRepo->srsCardsForUser($user['id']);
        $dueSrsCount = count(array_filter($allSrs, static fn ($c) => $sm2->isDue($c)));

        $availableLanguages = [];
        $availableTags = [];
        foreach ($allDecks as &$deck) {
            $deck['card_count'] = (int) ($cardCountsByDeck[$deck['id']] ?? 0);
            $deckDue = count(array_filter($allSrs, static fn ($c) => ($c['deck_id'] ?? null) === $deck['id'] && $sm2->isDue($c)));
            $deck['srs_due_count'] = $deckDue;

            $code = strtolower((string) ($deck['target_language_code'] ?? 'other'));
            $availableLanguages[$code] = (string) ($deck['target_language_label'] ?? strtoupper($code));
            foreach (($deck['tags'] ?? []) as $tg) {
                $availableTags[strtolower((string) $tg)] = (string) $tg;
            }
        }
        unset($deck);

        $filteredDecks = array_values(array_filter($allDecks, static function (array $d) use ($langFilter, $tagFilter, $search): bool {
            if ($langFilter !== '' && strtolower((string) ($d['target_language_code'] ?? '')) !== $langFilter) {
                return false;
            }
            if ($tagFilter !== '') {
                $tags = array_map('strtolower', is_array($d['tags'] ?? null) ? $d['tags'] : []);
                if (!in_array($tagFilter, $tags, true)) {
                    return false;
                }
            }
            if ($search !== '') {
                $hay = mb_strtolower(($d['title'] ?? '') . ' ' . ($d['description'] ?? '') . ' ' . ($d['target_language_label'] ?? ''), 'UTF-8');
                if (!str_contains($hay, $search)) {
                    return false;
                }
            }
            return true;
        }));

        // Sổ tay từ vựng hệ thống
        $systemVocab = $learnRepo->allSystemVocab();
        $cefrFilter = strtoupper(trim((string) $request->query('cefr', '')));
        if ($cefrFilter !== '') {
            $systemVocab = array_values(array_filter($systemVocab, static fn ($v) => ($v['cefr_level'] ?? '') === $cefrFilter));
        }

        Response::view('vocab/index', [
            'pageTitle' => 'Kho từ vựng & Bộ từ đa ngôn ngữ',
            'currentPath' => '/vocab',
            'tab' => $tab,
            'decks' => $filteredDecks,
            'totalDecksCount' => count($allDecks),
            'availableLanguages' => $availableLanguages,
            'availableTags' => $availableTags,
            'langFilter' => $langFilter,
            'tagFilter' => $tagFilter,
            'search' => (string) $request->query('q', ''),
            'dueSrsCount' => $dueSrsCount,
            'totalSrsCount' => count($allSrs),
            'systemVocab' => $systemVocab,
            'cefrFilter' => $cefrFilter,
        ]);
    }

    public function createForm(Request $request, array $params): void
    {
        Auth::requireAuth();
        Response::view('vocab/deck_form', [
            'pageTitle' => 'Tạo bộ từ vựng cá nhân mới',
            'currentPath' => '/vocab',
            'deck' => null,
            'presets' => app_config('language_presets', []),
            'colors' => app_config('deck_colors', ['emerald', 'sky', 'amber', 'rose', 'violet', 'indigo']),
        ]);
    }

    public function store(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $title = trim((string) $request->input('title', ''));
        $presetCode = trim((string) $request->input('language_preset', 'custom'));
        $customCode = strtolower(trim((string) $request->input('custom_language_code', '')));
        $customLabel = trim((string) $request->input('custom_language_label', ''));

        if ($title === '') {
            Response::redirect('/decks/create', 'error', 'Vui lòng nhập tên bộ từ vựng.');
        }

        $targetCode = $customCode !== '' ? $customCode : 'custom';
        $targetLabel = $customLabel !== '' ? $customLabel : 'Ngôn ngữ tùy chỉnh';
        $defaultDir = 'ltr';

        if ($presetCode !== 'custom') {
            foreach (app_config('language_presets', []) as $preset) {
                if ($preset['code'] === $presetCode) {
                    $targetCode = $preset['code'];
                    $targetLabel = $preset['label'];
                    $defaultDir = $preset['dir'];
                    break;
                }
            }
        } elseif ($customLabel === '') {
            Response::redirect('/decks/create', 'error', 'Vui lòng nhập tên ngôn ngữ đích khi chọn "Ngôn ngữ khác".');
        }

        $textDirection = (string) $request->input('text_direction', $defaultDir);
        if (!in_array($textDirection, ['ltr', 'rtl', 'auto'], true)) {
            $textDirection = 'auto';
        }

        $tagsRaw = (string) $request->input('tags', '');
        $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw)), static fn ($t) => $t !== ''));

        $deck = RepositoryFactory::customDecks()->createDeck([
            'id' => id_generate('deck'),
            'user_id' => $user['id'],
            'title' => $title,
            'target_language_code' => $targetCode,
            'target_language_label' => $targetLabel,
            'source_language_code' => trim((string) $request->input('source_language_code', 'vi')) ?: 'vi',
            'text_direction' => $textDirection,
            'color' => trim((string) $request->input('color', 'emerald')) ?: 'emerald',
            'emoji' => trim((string) $request->input('emoji', '📚')) ?: '📚',
            'description' => trim((string) $request->input('description', '')),
            'tags' => $tags,
            'created_at' => now_iso(),
        ]);

        Response::redirect('/decks/' . $deck['id'], 'success', 'Đã tạo bộ từ "' . $deck['title'] . '" (' . $deck['target_language_label'] . ')!');
    }

    public function show(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));

        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ vựng cá nhân.');
        }

        $cards = $deckRepo->cardsForDeck($deck['id']);
        $q = mb_strtolower(trim((string) $request->query('q', '')), 'UTF-8');
        if ($q !== '') {
            $cards = array_values(array_filter($cards, static function (array $c) use ($q): bool {
                $hay = mb_strtolower(($c['term'] ?? '') . ' ' . ($c['reading'] ?? '') . ' ' . ($c['meaning'] ?? '') . ' ' . implode(' ', $c['tags'] ?? []), 'UTF-8');
                return str_contains($hay, $q);
            }));
        }

        $speechLocale = speech_locale_for_lang((string) ($deck['target_language_code'] ?? ''));

        Response::view('vocab/deck_show', [
            'pageTitle' => $deck['title'],
            'currentPath' => '/vocab',
            'deck' => $deck,
            'cards' => $cards,
            'totalCards' => count($deckRepo->cardsForDeck($deck['id'])),
            'search' => (string) $request->query('q', ''),
            'speechLocale' => $speechLocale,
        ]);
    }

    public function editForm(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deck = RepositoryFactory::customDecks()->findDeck((string) ($params['id'] ?? ''));
        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ.');
        }

        Response::view('vocab/deck_form', [
            'pageTitle' => 'Sửa bộ từ: ' . $deck['title'],
            'currentPath' => '/vocab',
            'deck' => $deck,
            'presets' => app_config('language_presets', []),
            'colors' => app_config('deck_colors', ['emerald', 'sky', 'amber', 'rose', 'violet', 'indigo']),
        ]);
    }

    public function update(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ.');
        }

        $presetCode = trim((string) $request->input('language_preset', 'custom'));
        $targetCode = strtolower(trim((string) $request->input('custom_language_code', (string) $deck['target_language_code'])));
        $targetLabel = trim((string) $request->input('custom_language_label', (string) $deck['target_language_label']));

        if ($presetCode !== 'custom') {
            foreach (app_config('language_presets', []) as $preset) {
                if ($preset['code'] === $presetCode) {
                    $targetCode = $preset['code'];
                    $targetLabel = $preset['label'];
                    break;
                }
            }
        }

        $tagsRaw = (string) $request->input('tags', '');
        $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw)), static fn ($t) => $t !== ''));

        $deckRepo->updateDeck($deck['id'], [
            'title' => trim((string) $request->input('title', (string) $deck['title'])) ?: $deck['title'],
            'target_language_code' => $targetCode ?: 'custom',
            'target_language_label' => $targetLabel ?: 'Ngôn ngữ tùy chỉnh',
            'source_language_code' => trim((string) $request->input('source_language_code', 'vi')) ?: 'vi',
            'text_direction' => in_array($request->input('text_direction'), ['ltr', 'rtl', 'auto'], true) ? $request->input('text_direction') : 'auto',
            'color' => trim((string) $request->input('color', 'emerald')) ?: 'emerald',
            'emoji' => trim((string) $request->input('emoji', '📚')) ?: '📚',
            'description' => trim((string) $request->input('description', '')),
            'tags' => $tags,
        ]);

        Response::redirect('/decks/' . $deck['id'], 'success', 'Đã cập nhật thông tin bộ từ!');
    }

    public function delete(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        if ($deck !== null && ($deck['user_id'] ?? '') === $user['id']) {
            $deckRepo->deleteDeck($deck['id']);
            RepositoryFactory::learning()->deleteSrsCardsByDeck($user['id'], $deck['id']);
            Response::redirect('/vocab', 'success', 'Đã xóa bộ từ "' . $deck['title'] . '".');
        }
        Response::redirect('/vocab', 'error', 'Không thể xóa bộ từ.');
    }

    public function storeCard(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ.');
        }

        $term = trim((string) $request->input('term', ''));
        $meaning = trim((string) $request->input('meaning', ''));
        if ($term === '' || $meaning === '') {
            Response::redirect('/decks/' . $deck['id'], 'error', 'Vui lòng nhập ít nhất Từ/Cụm từ gốc và Nghĩa.');
        }

        $tagsRaw = (string) $request->input('tags', '');
        $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw)), static fn ($t) => $t !== ''));

        $deckRepo->createCard([
            'id' => id_generate('card'),
            'deck_id' => $deck['id'],
            'user_id' => $user['id'],
            'term' => $term,
            'reading' => trim((string) $request->input('reading', '')),
            'part_of_speech' => trim((string) $request->input('part_of_speech', '')),
            'meaning' => $meaning,
            'example_sentence' => trim((string) $request->input('example_sentence', '')),
            'example_translation' => trim((string) $request->input('example_translation', '')),
            'tags' => $tags,
            'notes' => trim((string) $request->input('notes', '')),
            'created_at' => now_iso(),
        ]);

        Response::redirect('/decks/' . $deck['id'], 'success', 'Đã thêm thẻ "' . $term . '"!');
    }

    public function updateCard(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deckId = (string) ($params['id'] ?? '');
        $cardId = (string) ($params['cardId'] ?? '');
        $card = $deckRepo->findCard($cardId);

        if ($card === null || ($card['deck_id'] ?? '') !== $deckId || ($card['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/decks/' . $deckId, 'error', 'Không tìm thấy thẻ từ.');
        }

        $tagsRaw = (string) $request->input('tags', '');
        $tags = array_values(array_filter(array_map('trim', explode(',', $tagsRaw)), static fn ($t) => $t !== ''));

        $deckRepo->updateCard($cardId, [
            'term' => trim((string) $request->input('term', (string) $card['term'])) ?: $card['term'],
            'reading' => trim((string) $request->input('reading', '')),
            'part_of_speech' => trim((string) $request->input('part_of_speech', '')),
            'meaning' => trim((string) $request->input('meaning', (string) $card['meaning'])) ?: $card['meaning'],
            'example_sentence' => trim((string) $request->input('example_sentence', '')),
            'example_translation' => trim((string) $request->input('example_translation', '')),
            'tags' => $tags,
            'notes' => trim((string) $request->input('notes', '')),
        ]);

        Response::redirect('/decks/' . $deckId, 'success', 'Đã cập nhật thẻ từ!');
    }

    public function deleteCard(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deckId = (string) ($params['id'] ?? '');
        $cardId = (string) ($params['cardId'] ?? '');
        $card = $deckRepo->findCard($cardId);

        if ($card !== null && ($card['deck_id'] ?? '') === $deckId && ($card['user_id'] ?? '') === $user['id']) {
            $deckRepo->deleteCard($cardId);
            Response::redirect('/decks/' . $deckId, 'success', 'Đã xóa thẻ từ.');
        }
        Response::redirect('/decks/' . $deckId, 'error', 'Không tìm thấy thẻ để xóa.');
    }

    public function csvTemplate(Request $request, array $params): void
    {
        Auth::requireAuth();
        $csv = (new CsvService())->generateWithBom(
            ['term', 'reading', 'part_of_speech', 'meaning', 'example_sentence', 'example_translation', 'tags', 'notes'],
            [
                ['ありがとう', 'A-ri-ga-tou', 'câu cảm ơn', 'Cảm ơn (thân mật)', '手伝ってくれてありがとう！', 'Cảm ơn vì đã giúp mình nhé!', 'giao-tiep;co-ban', 'Dùng với bạn bè hoặc người thân'],
                ['すみません', 'Su-mi-ma-sen', 'cụm từ', 'Xin lỗi / Cho tôi hỏi', 'すみません、駅はどこですか？', 'Xin lỗi, nhà ga ở đâu vậy ạ?', 'du-lich', 'Dùng rất phổ biến ở Nhật'],
            ]
        );
        Response::csvDownload('hanplay-custom-deck-template.csv', $csv);
    }

    public function exportCsv(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ để xuất CSV.');
        }

        $cards = $deckRepo->cardsForDeck($deck['id']);
        $rows = [];
        foreach ($cards as $c) {
            $rows[] = [
                (string) ($c['term'] ?? ''),
                (string) ($c['reading'] ?? ''),
                (string) ($c['part_of_speech'] ?? ''),
                (string) ($c['meaning'] ?? ''),
                (string) ($c['example_sentence'] ?? ''),
                (string) ($c['example_translation'] ?? ''),
                implode(';', is_array($c['tags'] ?? null) ? $c['tags'] : []),
                (string) ($c['notes'] ?? ''),
            ];
        }

        $csv = (new CsvService())->generateWithBom(
            ['term', 'reading', 'part_of_speech', 'meaning', 'example_sentence', 'example_translation', 'tags', 'notes'],
            $rows
        );
        $safeName = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower($deck['id'])) . '.csv';
        Response::csvDownload($safeName, $csv);
    }

    public function importCsv(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ.');
        }

        $content = '';
        $file = $request->file('csv_file');
        if ($file !== null && is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            $content = (string) file_get_contents((string) $file['tmp_name']);
        } else {
            $content = trim((string) $request->input('csv_text', ''));
        }

        if ($content === '') {
            Response::redirect('/decks/' . $deck['id'], 'error', 'Vui lòng chọn file CSV UTF-8 hoặc dán nội dung CSV.');
        }

        $parsed = (new CsvService())->parse($content);
        $imported = 0;
        foreach ($parsed['rows'] as $row) {
            $term = trim((string) ($row['term'] ?? ''));
            $meaning = trim((string) ($row['meaning'] ?? ''));
            if ($term === '' || $meaning === '') {
                continue;
            }
            $rawTags = str_replace(';', ',', (string) ($row['tags'] ?? ''));
            $tags = array_values(array_filter(array_map('trim', explode(',', $rawTags)), static fn ($t) => $t !== ''));

            $deckRepo->createCard([
                'id' => id_generate('card'),
                'deck_id' => $deck['id'],
                'user_id' => $user['id'],
                'term' => $term,
                'reading' => trim((string) ($row['reading'] ?? '')),
                'part_of_speech' => trim((string) ($row['part_of_speech'] ?? '')),
                'meaning' => $meaning,
                'example_sentence' => trim((string) ($row['example_sentence'] ?? '')),
                'example_translation' => trim((string) ($row['example_translation'] ?? '')),
                'tags' => $tags,
                'notes' => trim((string) ($row['notes'] ?? '')),
                'created_at' => now_iso(),
            ]);
            $imported++;
        }

        if ($imported === 0) {
            Response::redirect('/decks/' . $deck['id'], 'error', 'Không có dòng hợp lệ nào được nhập. Hãy chắc chắn file CSV có cột header "term" và "meaning".');
        }

        Response::redirect('/decks/' . $deck['id'], 'success', 'Đã nhập thành công ' . $imported . ' thẻ từ vào bộ "' . $deck['title'] . '"!');
    }

    public function study(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $deckRepo = RepositoryFactory::customDecks();
        $deck = $deckRepo->findDeck((string) ($params['id'] ?? ''));
        $mode = strtolower((string) ($params['mode'] ?? 'flashcard'));

        if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy bộ từ.');
        }

        $cards = $deckRepo->cardsForDeck($deck['id']);
        if (empty($cards)) {
            Response::redirect('/decks/' . $deck['id'], 'info', 'Bộ từ chưa có thẻ nào. Hãy thêm thẻ hoặc Import CSV trước khi học.');
        }

        // Chế độ 2: Đưa toàn bộ thẻ của bộ vào hàng đợi SRS SM-2 và mở thẳng giao diện SRS lọc theo bộ
        if ($mode === 'srs') {
            $learnRepo = RepositoryFactory::learning();
            $added = 0;
            foreach ($cards as $c) {
                $exists = $learnRepo->findSrsBySource($user['id'], 'custom_card', $c['id']);
                if ($exists === null) {
                    $learnRepo->upsertSrsCard([
                        'id' => id_generate('srs'),
                        'user_id' => $user['id'],
                        'source_type' => 'custom_card',
                        'source_id' => $c['id'],
                        'deck_id' => $deck['id'],
                        'language_code' => $deck['target_language_code'],
                        'language_label' => $deck['target_language_label'],
                        'text_direction' => $deck['text_direction'] ?? 'auto',
                        'term' => $c['term'],
                        'reading' => $c['reading'] ?? '',
                        'meaning' => $c['meaning'],
                        'example_sentence' => $c['example_sentence'] ?? '',
                        'example_translation' => $c['example_translation'] ?? '',
                        'repetitions' => 0,
                        'interval_days' => 0,
                        'ease_factor' => (float) app_config('sm2.default_ease_factor', 2.5),
                        'lapses' => 0,
                        'review_count' => 0,
                        'last_rating' => null,
                        'last_reviewed_at' => null,
                        'next_review_at' => now_iso(),
                    ]);
                    $added++;
                }
            }
            if ($added > 0) {
                flash_set('success', 'Đã đồng bộ ' . $added . ' thẻ mới của bộ "' . $deck['title'] . '" vào hàng đợi SRS SM-2!');
            }
            Response::redirect('/practice/srs?scope=' . urlencode('deck:' . $deck['id']) . '&all_cards=1');
        }

        if ($mode === 'quiz' && count($cards) < 4) {
            Response::redirect('/decks/' . $deck['id'], 'error', 'Chế độ Trắc nghiệm nhanh yêu cầu tối thiểu 4 thẻ trong bộ từ (hiện có ' . count($cards) . ' thẻ).');
        }

        if (!in_array($mode, ['flashcard', 'quiz', 'type'], true)) {
            $mode = 'flashcard';
        }

        $modeTitle = match ($mode) {
            'quiz' => 'Trắc nghiệm nhanh',
            'type' => 'Gõ kiểm tra',
            default => 'Thẻ lật 3D',
        };

        Response::view('vocab/study', [
            'pageTitle' => $modeTitle . ': ' . $deck['title'],
            'currentPath' => '/vocab',
            'deck' => $deck,
            'cards' => $cards,
            'mode' => $mode,
            'modeTitle' => $modeTitle,
            'speechLocale' => speech_locale_for_lang((string) ($deck['target_language_code'] ?? '')),
            'extraScripts' => ['deck-study.js'],
        ]);
    }

    public function studyComplete(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $score = max(0, (int) $request->input('score', 0));
        $total = max(1, (int) $request->input('total', 1));
        $accuracy = (int) round(($score / $total) * 100);
        $reward = (new GamificationService())->recordActivity($user['id'], 15, 3, $total, $accuracy, 'vocabulary');
        Response::json(['ok' => true, 'xp_earned' => $reward['xp_earned'] ?? 15]);
    }
}

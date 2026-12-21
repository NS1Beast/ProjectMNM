<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\AnswerMatcherService;
use App\Services\GamificationService;
use App\Services\Sm2Service;

final class PracticeController
{
    public function hub(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $learnRepo = RepositoryFactory::learning();
        $sm2 = new Sm2Service();

        $unresolvedMistakes = $learnRepo->mistakesForUser($user['id'], true);
        $srsCards = $learnRepo->srsCardsForUser($user['id']);
        $dueSrs = array_values(array_filter($srsCards, static fn ($c) => $sm2->isDue($c)));
        $weakWords = array_values(array_filter($learnRepo->allSystemVocab(), static fn ($w) => ((int) ($w['weak_score'] ?? 0)) >= 65));

        Response::view('practice/hub', [
            'pageTitle' => 'Practice Hub — Ôn tập chuyên sâu',
            'currentPath' => '/practice',
            'counts' => [
                'mistakes' => count($unresolvedMistakes),
                'weak_words' => count($weakWords),
                'srs_due' => count($dueSrs),
                'srs_total' => count($srsCards),
                'dictation' => count($learnRepo->allDictationTracks()),
                'reading' => count($learnRepo->allReadingPassages()),
                'ipa' => count($learnRepo->allIpaChart()),
            ],
        ]);
    }

    public function mistakes(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $learnRepo = RepositoryFactory::learning();
        $currRepo = RepositoryFactory::curriculum();

        $mistakes = $learnRepo->mistakesForUser($user['id'], false);
        $items = [];
        foreach ($mistakes as $m) {
            $ex = $currRepo->findExercise((string) ($m['exercise_id'] ?? ''));
            if ($ex === null) {
                continue;
            }
            $items[] = [
                'mistake' => $m,
                'exercise' => $ex,
            ];
        }

        Response::view('practice/mistakes', [
            'pageTitle' => 'Ôn lỗi sai (Mistakes)',
            'currentPath' => '/practice',
            'items' => $items,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function resolveMistakeCheck(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $mistakeId = trim((string) $request->input('mistake_id', ''));
        $exerciseId = trim((string) $request->input('exercise_id', ''));
        $answer = $request->input('answer', '');

        $ex = RepositoryFactory::curriculum()->findExercise($exerciseId);
        if ($ex === null) {
            Response::json(['ok' => false, 'error' => 'Câu hỏi không tồn tại'], 404);
            return;
        }

        $matcher = new AnswerMatcherService();
        $payload = $ex['payload'] ?? [];
        $type = (string) ($ex['type'] ?? 'mcq');
        $isCorrect = false;
        $correctDisplay = '';

        if ($type === 'mcq' || $type === 'listen_select') {
            $correctIdx = (int) ($payload['correct_index'] ?? 0);
            $isCorrect = ((int) $answer) === $correctIdx;
            $correctDisplay = (string) ($payload['options'][$correctIdx] ?? '');
        } else {
            $accepted = is_array($payload['accepted_answers'] ?? null) ? $payload['accepted_answers'] : [];
            $isCorrect = $matcher->matchesAccepted((string) $answer, $accepted);
            $correctDisplay = (string) ($accepted[0] ?? ($payload['expected_sentence'] ?? ''));
        }

        if ($isCorrect) {
            RepositoryFactory::learning()->resolveMistake($mistakeId);
            (new GamificationService())->recordActivity($user['id'], 10, 1, 0, 100, 'grammar');
        }

        Response::json([
            'ok' => true,
            'is_correct' => $isCorrect,
            'correct_answer' => $correctDisplay,
            'explanation' => (string) ($payload['explanation'] ?? ''),
        ]);
    }

    public function weakWords(Request $request, array $params): void
    {
        Auth::requireAuth();
        $words = RepositoryFactory::learning()->allSystemVocab();
        usort($words, static fn ($a, $b) => ((int) ($b['weak_score'] ?? 0)) <=> ((int) ($a['weak_score'] ?? 0)));

        Response::view('practice/weak_words', [
            'pageTitle' => 'Ôn từ vựng yếu (Words)',
            'currentPath' => '/practice',
            'words' => $words,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function srs(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $learnRepo = RepositoryFactory::learning();
        $deckRepo = RepositoryFactory::customDecks();
        $sm2 = new Sm2Service();

        $scope = (string) $request->query('scope', 'all'); // all | system | deck:<id>
        $includeUpcoming = (bool) $request->query('all_cards', false);

        $allCards = $learnRepo->srsCardsForUser($user['id']);
        $decks = $deckRepo->decksForUser($user['id']);

        $filtered = array_values(array_filter($allCards, static function (array $c) use ($scope): bool {
            if ($scope === 'system') {
                return ($c['source_type'] ?? '') === 'system_vocab';
            }
            if (str_starts_with($scope, 'deck:')) {
                $deckId = substr($scope, 5);
                return ($c['deck_id'] ?? '') === $deckId;
            }
            return true;
        }));

        $dueCards = array_values(array_filter($filtered, static fn ($c) => $sm2->isDue($c)));
        $queue = $includeUpcoming ? $filtered : $dueCards;

        foreach ($queue as &$card) {
            $card['previews'] = $sm2->previewRatings($card);
            $card['speech_locale'] = speech_locale_for_lang((string) ($card['language_code'] ?? 'en'));
        }
        unset($card);

        Response::view('practice/srs', [
            'pageTitle' => 'Ôn tập SRS SM-2 minh bạch',
            'currentPath' => '/practice',
            'scope' => $scope,
            'includeUpcoming' => $includeUpcoming,
            'decks' => $decks,
            'dueCount' => count($dueCards),
            'totalInScope' => count($filtered),
            'queue' => $queue,
            'extraScripts' => ['srs-engine.js'],
        ]);
    }

    public function reviewSrs(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $cardId = trim((string) $request->input('card_id', ''));
        $rating = strtolower(trim((string) $request->input('rating', 'good')));

        $learnRepo = RepositoryFactory::learning();
        $card = $learnRepo->findSrsCard($cardId);
        if ($card === null || ($card['user_id'] ?? '') !== $user['id']) {
            Response::json(['ok' => false, 'error' => 'Không tìm thấy thẻ SRS'], 404);
            return;
        }

        $sm2 = new Sm2Service();
        $updated = $sm2->review($card, $rating);
        $learnRepo->upsertSrsCard($updated);

        (new GamificationService())->recordActivity($user['id'], $rating === 'again' ? 2 : 6, 1, 1, null, 'vocabulary');

        Response::json([
            'ok' => true,
            'card' => $updated,
            'next_previews' => $sm2->previewRatings($updated),
        ]);
    }

    public function enqueueSystemVocab(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $vocabId = trim((string) $request->input('vocab_id', ''));
        $learnRepo = RepositoryFactory::learning();
        $vocab = $learnRepo->findSystemVocab($vocabId);
        if ($vocab === null) {
            Response::redirect('/vocab', 'error', 'Không tìm thấy từ vựng hệ thống.');
        }

        $existing = $learnRepo->findSrsBySource($user['id'], 'system_vocab', $vocabId);
        if ($existing === null) {
            $learnRepo->upsertSrsCard([
                'id' => id_generate('srs'),
                'user_id' => $user['id'],
                'source_type' => 'system_vocab',
                'source_id' => $vocab['id'],
                'deck_id' => null,
                'language_code' => 'en',
                'language_label' => 'Tiếng Anh',
                'text_direction' => 'ltr',
                'term' => $vocab['term'],
                'reading' => $vocab['reading'] ?? '',
                'meaning' => $vocab['meaning'],
                'example_sentence' => $vocab['example_sentence'] ?? '',
                'example_translation' => $vocab['example_translation'] ?? '',
                'repetitions' => 0,
                'interval_days' => 0,
                'ease_factor' => (float) app_config('sm2.default_ease_factor', 2.5),
                'lapses' => 0,
                'review_count' => 0,
                'last_rating' => null,
                'last_reviewed_at' => null,
                'next_review_at' => now_iso(),
            ]);
            flash_set('success', 'Đã đưa "' . $vocab['term'] . '" vào hàng đợi SRS SM-2!');
        } else {
            flash_set('info', 'Từ "' . $vocab['term'] . '" đã có sẵn trong hàng đợi SRS.');
        }

        $redirect = (string) $request->input('redirect', '/vocab?tab=system');
        Response::redirect($redirect);
    }

    public function dictation(Request $request, array $params): void
    {
        Auth::requireAuth();
        $tracks = RepositoryFactory::learning()->allDictationTracks();
        Response::view('practice/dictation', [
            'pageTitle' => 'Luyện nghe chép chính tả (Dictation)',
            'currentPath' => '/practice',
            'tracks' => $tracks,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function checkDictation(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $trackId = trim((string) $request->input('track_id', ''));
        $typed = (string) $request->input('typed', '');

        $track = null;
        foreach (RepositoryFactory::learning()->allDictationTracks() as $t) {
            if (($t['id'] ?? '') === $trackId) {
                $track = $t;
                break;
            }
        }
        if ($track === null) {
            Response::json(['ok' => false, 'error' => 'Không tìm thấy bài Dictation'], 404);
            return;
        }

        $matcher = new AnswerMatcherService();
        $diff = $matcher->diffWords((string) $track['text'], $typed);

        if ($diff['accuracy'] >= 70) {
            (new GamificationService())->recordActivity($user['id'], 12, 2, 0, $diff['accuracy'], 'listening');
        }

        Response::json([
            'ok' => true,
            'diff' => $diff,
            'expected' => $track['text'],
            'vietnamese' => $track['vietnamese'] ?? '',
        ]);
    }

    public function reading(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $passages = RepositoryFactory::learning()->allReadingPassages();
        $activeId = (string) $request->query('id', $passages[0]['id'] ?? '');
        $activePassage = $passages[0] ?? null;
        foreach ($passages as $p) {
            if (($p['id'] ?? '') === $activeId) {
                $activePassage = $p;
                break;
            }
        }
        $decks = RepositoryFactory::customDecks()->decksForUser($user['id']);

        Response::view('practice/reading', [
            'pageTitle' => 'Đọc bài tra từ 1 chạm',
            'currentPath' => '/practice',
            'passages' => $passages,
            'activePassage' => $activePassage,
            'decks' => $decks,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function saveReadingWord(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $target = (string) $request->input('target', 'srs'); // srs | deck
        $deckId = trim((string) $request->input('deck_id', ''));
        $term = trim((string) $request->input('term', ''));
        $reading = trim((string) $request->input('reading', ''));
        $pos = trim((string) $request->input('part_of_speech', ''));
        $meaning = trim((string) $request->input('meaning', ''));
        $example = trim((string) $request->input('example', ''));

        if ($term === '' || $meaning === '') {
            Response::json(['ok' => false, 'error' => 'Thiếu thông tin từ vựng'], 422);
            return;
        }

        $learnRepo = RepositoryFactory::learning();
        if ($target === 'deck') {
            $deckRepo = RepositoryFactory::customDecks();
            $deck = $deckRepo->findDeck($deckId);
            if ($deck === null || ($deck['user_id'] ?? '') !== $user['id']) {
                Response::json(['ok' => false, 'error' => 'Bộ từ cá nhân không hợp lệ'], 404);
                return;
            }
            $deckRepo->createCard([
                'id' => id_generate('card'),
                'deck_id' => $deck['id'],
                'user_id' => $user['id'],
                'term' => $term,
                'reading' => $reading,
                'part_of_speech' => $pos,
                'meaning' => $meaning,
                'example_sentence' => $example,
                'example_translation' => '',
                'tags' => ['reading-saved'],
                'notes' => 'Lưu từ bài Đọc 1 chạm',
                'created_at' => now_iso(),
            ]);
            Response::json(['ok' => true, 'message' => 'Đã lưu "' . $term . '" vào bộ "' . $deck['title'] . '"!']);
            return;
        }

        $sourceId = 'read-' . strtolower($term);
        $existing = $learnRepo->findSrsBySource($user['id'], 'reading', $sourceId);
        if ($existing === null) {
            $learnRepo->upsertSrsCard([
                'id' => id_generate('srs'),
                'user_id' => $user['id'],
                'source_type' => 'reading',
                'source_id' => $sourceId,
                'deck_id' => null,
                'language_code' => 'en',
                'language_label' => 'Tiếng Anh',
                'text_direction' => 'ltr',
                'term' => $term,
                'reading' => $reading,
                'meaning' => $meaning,
                'example_sentence' => $example,
                'example_translation' => '',
                'repetitions' => 0,
                'interval_days' => 0,
                'ease_factor' => (float) app_config('sm2.default_ease_factor', 2.5),
                'lapses' => 0,
                'review_count' => 0,
                'last_rating' => null,
                'last_reviewed_at' => null,
                'next_review_at' => now_iso(),
            ]);
        }

        Response::json(['ok' => true, 'message' => 'Đã lưu "' . $term . '" vào hàng đợi SRS SM-2!']);
    }

    public function pronunciation(Request $request, array $params): void
    {
        Auth::requireAuth();
        $ipa = RepositoryFactory::learning()->allIpaChart();
        $shadowingLines = [
            ['id' => 'sh-1', 'level' => 'A1', 'text' => 'Could I have an iced coffee with less sugar, please?', 'ipa' => '/kʊd aɪ hæv ən aɪst ˈkɒfi wɪð les ˈʃʊɡər pliːz/', 'vi' => 'Cho mình một ly cà phê đá ít đường nhé.'],
            ['id' => 'sh-2', 'level' => 'A2', 'text' => 'Excuse me, could you tell me how to get to the train station?', 'ipa' => '/ɪkˈskjuːz miː kʊd juː tel miː haʊ tuː ɡet tuː ðə treɪn ˈsteɪʃən/', 'vi' => 'Xin lỗi, bạn chỉ giúp mình đường ra ga tàu được không?'],
            ['id' => 'sh-3', 'level' => 'B1', 'text' => 'Let us reschedule the meeting so everyone stays on the same page.', 'ipa' => '/let ʌs ˌriːˈskedʒuːl ðə ˈmiːtɪŋ səʊ ˈevriwʌn steɪz ɒn ðə seɪm peɪdʒ/', 'vi' => 'Hãy dời lịch họp để mọi người đều thống nhất thông tin.'],
        ];

        Response::view('practice/pronunciation', [
            'pageTitle' => 'Phát âm IPA & Shadowing thủ công',
            'currentPath' => '/practice',
            'ipaChart' => $ipa,
            'shadowingLines' => $shadowingLines,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function rapidReview(Request $request, array $params): void
    {
        Auth::requireAuth();
        $exercises = array_values(array_filter(
            RepositoryFactory::curriculum()->allExercises(),
            static fn ($ex) => in_array($ex['type'] ?? '', ['mcq', 'fill_blank'], true)
        ));

        Response::view('practice/rapid', [
            'pageTitle' => 'Rapid Review — Luyện tốc độ miễn phí',
            'currentPath' => '/practice',
            'exercises' => $exercises,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function matchMadness(Request $request, array $params): void
    {
        Auth::requireAuth();
        $words = RepositoryFactory::learning()->allSystemVocab();
        Response::view('practice/match', [
            'pageTitle' => 'Match Madness — Ghép cặp tốc độ',
            'currentPath' => '/practice',
            'words' => $words,
            'extraScripts' => ['practice.js'],
        ]);
    }

    public function speedReward(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $score = max(0, (int) $request->input('score', 0));
        $mode = (string) $request->input('mode', 'rapid');
        $xp = min(40, max(5, $score * 3));
        $reward = (new GamificationService())->recordActivity($user['id'], $xp, 2, 0, 90, $mode === 'match' ? 'vocabulary' : 'grammar');
        Response::json(['ok' => true, 'xp_earned' => $reward['xp_earned'] ?? $xp]);
    }
}

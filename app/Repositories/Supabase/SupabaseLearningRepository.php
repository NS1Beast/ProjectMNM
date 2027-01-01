<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\LearningRepositoryInterface;

final class SupabaseLearningRepository implements LearningRepositoryInterface
{
    private const SHARED_TTL = 1800;
    private const USER_TTL = 300;
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    /**
     * Tải song song toàn bộ bảng cần cho /practice Hub chỉ trong 1 vòng mạng (curl_multi).
     */
    public function warmPracticeHub(string $userId): void
    {
        $batch = [];
        if (Cache::sessionGet('mistakes.' . $userId) === null) {
            $batch['mistakes'] = [
                'table' => 'user_mistakes',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'updated_at.desc,id.asc'],
            ];
        }
        if (Cache::sessionGet('srs.' . $userId) === null) {
            $batch['srs'] = [
                'table' => 'srs_cards',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'next_review_at.asc,id.asc'],
            ];
        }
        if (!Cache::has('learn.system_vocab')) {
            $batch['system_vocab'] = ['table' => 'system_vocab', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('learn.dictation')) {
            $batch['dictation'] = ['table' => 'dictation_tracks', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('learn.reading')) {
            $batch['reading'] = ['table' => 'reading_passages', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('learn.ipa')) {
            $batch['ipa'] = ['table' => 'ipa_chart', 'query' => ['order' => 'order_index.asc,id.asc']];
        }

        if ($batch === []) {
            return;
        }

        $res = $this->client->selectMany($batch);
        if (isset($res['mistakes'])) {
            Cache::sessionSet('mistakes.' . $userId, array_map([$this, 'hydrateMistake'], $res['mistakes']), self::USER_TTL);
        }
        if (isset($res['srs'])) {
            Cache::sessionSet('srs.' . $userId, array_map([$this, 'hydrateSrsCard'], $res['srs']), self::USER_TTL);
        }
        if (isset($res['system_vocab'])) {
            Cache::set('learn.system_vocab', array_map([$this, 'hydrateSystemVocab'], $res['system_vocab']), self::SHARED_TTL);
        }
        if (isset($res['dictation'])) {
            Cache::set('learn.dictation', $res['dictation'], self::SHARED_TTL);
        }
        if (isset($res['reading'])) {
            Cache::set('learn.reading', array_map([$this, 'hydrateReadingPassage'], $res['reading']), self::SHARED_TTL);
        }
        if (isset($res['ipa'])) {
            $ipaRows = $res['ipa'];
            foreach ($ipaRows as &$row) {
                $row['order_index'] = (int) ($row['order_index'] ?? 1);
            }
            unset($row);
            Cache::set('learn.ipa', $ipaRows, self::SHARED_TTL);
        }
    }

    /**
     * Tải song song toàn bộ dữ liệu trang Hồ sơ (/profile) chỉ trong 1 vòng mạng.
     */
    public function warmProfile(string $userId): void
    {
        $batch = [];
        if (Cache::sessionGet('progress.' . $userId) === null) {
            $batch['progress'] = [
                'table' => 'user_progress',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'updated_at.asc', 'limit' => '1000'],
            ];
        }
        if (Cache::sessionGet('decks.' . $userId) === null) {
            $batch['decks'] = [
                'table' => 'custom_decks',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.desc,id.asc'],
            ];
        }
        if (Cache::sessionGet('srs.' . $userId) === null) {
            $batch['srs'] = [
                'table' => 'srs_cards',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'next_review_at.asc,id.asc'],
            ];
        }
        if ($batch === []) {
            return;
        }
        $res = $this->client->selectMany($batch);
        if (isset($res['progress'])) {
            Cache::sessionSet('progress.' . $userId, array_map([$this, 'hydrateProgress'], $res['progress']), self::USER_TTL);
        }
        if (isset($res['decks'])) {
            $decks = array_map(static function (array $row): array {
                $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
                return $row;
            }, $res['decks']);
            Cache::sessionSet('decks.' . $userId, $decks, self::USER_TTL);
        }
        if (isset($res['srs'])) {
            Cache::sessionSet('srs.' . $userId, array_map([$this, 'hydrateSrsCard'], $res['srs']), self::USER_TTL);
        }
    }

    /**
     * Tải song song toàn bộ dữ liệu trang Kho từ vựng (/vocab) chỉ trong 1 vòng mạng.
     */
    public function warmVocabPage(string $userId): void
    {
        $batch = [];
        if (Cache::sessionGet('decks.' . $userId) === null) {
            $batch['decks'] = [
                'table' => 'custom_decks',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.desc,id.asc'],
            ];
        }
        if (Cache::sessionGet('cards.' . $userId) === null) {
            $batch['cards'] = [
                'table' => 'custom_cards',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.asc,id.asc'],
            ];
        }
        if (Cache::sessionGet('srs.' . $userId) === null) {
            $batch['srs'] = [
                'table' => 'srs_cards',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'next_review_at.asc,id.asc'],
            ];
        }
        if (!Cache::has('learn.system_vocab')) {
            $batch['system_vocab'] = ['table' => 'system_vocab', 'query' => ['order' => 'id.asc']];
        }
        if ($batch === []) {
            return;
        }
        $res = $this->client->selectMany($batch);
        if (isset($res['decks'])) {
            $decks = array_map(static function (array $row): array {
                $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
                return $row;
            }, $res['decks']);
            Cache::sessionSet('decks.' . $userId, $decks, self::USER_TTL);
        }
        if (isset($res['cards'])) {
            $cards = array_map(static function (array $row): array {
                $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
                return $row;
            }, $res['cards']);
            Cache::sessionSet('cards.' . $userId, $cards, self::USER_TTL);
        }
        if (isset($res['srs'])) {
            Cache::sessionSet('srs.' . $userId, array_map([$this, 'hydrateSrsCard'], $res['srs']), self::USER_TTL);
        }
        if (isset($res['system_vocab'])) {
            Cache::set('learn.system_vocab', array_map([$this, 'hydrateSystemVocab'], $res['system_vocab']), self::SHARED_TTL);
        }
    }

    // -------------------------------------------------------------------------
    // User Progress
    // -------------------------------------------------------------------------

    public function progressForUser(string $userId): array
    {
        return Cache::sessionRemember('progress.' . $userId, self::USER_TTL, function () use ($userId): array {
            $rows = $this->client->select('user_progress', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'updated_at.asc',
            ]);
            return array_map([$this, 'hydrateProgress'], $rows);
        });
    }

    public function upsertLessonProgress(string $userId, string $lessonId, array $data): array
    {
        $existing = $this->client->findOne('user_progress', [
            'user_id' => SupabaseClient::eq($userId),
            'lesson_id' => SupabaseClient::eq($lessonId),
        ]);

        $merged = array_merge(
            [
                'id' => id_generate('prog'),
                'user_id' => $userId,
                'lesson_id' => $lessonId,
                'status' => 'unlocked',
                'best_accuracy' => 0,
                'attempts' => 0,
                'legendary_completed' => false,
            ],
            $existing !== null ? $this->hydrateProgress($existing) : [],
            $data,
            ['updated_at' => now_iso()]
        );

        $row = $this->client->upsert('user_progress', [
            'id' => (string) $merged['id'],
            'user_id' => $userId,
            'lesson_id' => $lessonId,
            'status' => (string) ($merged['status'] ?? 'unlocked'),
            'best_accuracy' => (int) ($merged['best_accuracy'] ?? 0),
            'attempts' => (int) ($merged['attempts'] ?? 0),
            'legendary_completed' => (bool) ($merged['legendary_completed'] ?? false),
            'updated_at' => (string) $merged['updated_at'],
        ], 'user_id,lesson_id');

        Cache::sessionForget('progress.' . $userId);
        return $this->hydrateProgress($row);
    }

    // -------------------------------------------------------------------------
    // User Mistakes
    // -------------------------------------------------------------------------

    public function mistakesForUser(string $userId, bool $onlyUnresolved = false): array
    {
        $all = Cache::sessionRemember('mistakes.' . $userId, self::USER_TTL, function () use ($userId): array {
            $rows = $this->client->select('user_mistakes', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'updated_at.desc,id.asc',
            ]);
            return array_map([$this, 'hydrateMistake'], $rows);
        });

        if (!$onlyUnresolved) {
            return $all;
        }
        return array_values(array_filter($all, static fn (array $m): bool => empty($m['resolved'])));
    }

    public function recordMistake(string $userId, string $exerciseId, string $submittedAnswer): array
    {
        $now = now_iso();
        $existing = null;
        $cachedMistakes = Cache::sessionGet('mistakes.' . $userId);
        if (is_array($cachedMistakes)) {
            foreach ($cachedMistakes as $cm) {
                if (($cm['exercise_id'] ?? '') === $exerciseId) {
                    $existing = $cm;
                    break;
                }
            }
        } else {
            $existing = $this->client->findOne('user_mistakes', [
                'user_id' => SupabaseClient::eq($userId),
                'exercise_id' => SupabaseClient::eq($exerciseId),
            ]);
        }

        if ($existing !== null) {
            $updated = $this->client->update('user_mistakes', [
                'id' => SupabaseClient::eq((string) $existing['id']),
            ], [
                'wrong_count' => ((int) ($existing['wrong_count'] ?? 1)) + 1,
                'last_wrong_answer' => $submittedAnswer,
                'resolved' => false,
                'resolved_at' => null,
                'updated_at' => $now,
            ]);
            Cache::sessionForget('mistakes.' . $userId);
            return $updated !== null ? $this->hydrateMistake($updated) : $this->hydrateMistake($existing);
        }

        $row = $this->client->insert('user_mistakes', [
            'id' => id_generate('mst'),
            'user_id' => $userId,
            'exercise_id' => $exerciseId,
            'wrong_count' => 1,
            'last_wrong_answer' => $submittedAnswer,
            'resolved' => false,
            'resolved_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        Cache::sessionForget('mistakes.' . $userId);
        return $this->hydrateMistake($row);
    }

    public function resolveMistake(string $mistakeId): ?array
    {
        $now = now_iso();
        $row = $this->client->update('user_mistakes', [
            'id' => SupabaseClient::eq($mistakeId),
        ], [
            'resolved' => true,
            'resolved_at' => $now,
            'updated_at' => $now,
        ]);
        if ($row !== null && !empty($row['user_id'])) {
            Cache::sessionForget('mistakes.' . $row['user_id']);
        }
        return $row !== null ? $this->hydrateMistake($row) : null;
    }

    // -------------------------------------------------------------------------
    // System Vocab
    // -------------------------------------------------------------------------

    public function allSystemVocab(): array
    {
        return Cache::remember('learn.system_vocab', self::SHARED_TTL, function (): array {
            $rows = $this->client->select('system_vocab', ['order' => 'id.asc']);
            return array_map([$this, 'hydrateSystemVocab'], $rows);
        });
    }

    public function findSystemVocab(string $id): ?array
    {
        foreach ($this->allSystemVocab() as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public function createSystemVocab(array $data): array
    {
        $row = $this->client->insert('system_vocab', [
            'id' => (string) ($data['id'] ?? id_generate('sv')),
            'term' => (string) ($data['term'] ?? ''),
            'reading' => (string) ($data['reading'] ?? ''),
            'part_of_speech' => (string) ($data['part_of_speech'] ?? 'danh từ'),
            'meaning' => (string) ($data['meaning'] ?? ''),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            'example_sentence' => (string) ($data['example_sentence'] ?? ''),
            'example_translation' => (string) ($data['example_translation'] ?? ''),
            'weak_score' => (int) ($data['weak_score'] ?? 0),
            'audio_url' => (string) ($data['audio_url'] ?? ''),
            'tags' => is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
        ]);
        Cache::forget('learn.system_vocab');
        return $this->hydrateSystemVocab($row);
    }

    // -------------------------------------------------------------------------
    // SRS SM-2 Cards
    // -------------------------------------------------------------------------

    public function srsCardsForUser(string $userId): array
    {
        return Cache::sessionRemember('srs.' . $userId, self::USER_TTL, function () use ($userId): array {
            $rows = $this->client->select('srs_cards', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'next_review_at.asc,id.asc',
            ]);
            return array_map([$this, 'hydrateSrsCard'], $rows);
        });
    }

    public function findSrsCard(string $id): ?array
    {
        $uid = $_SESSION['auth_user_id'] ?? null;
        if (is_string($uid) && $uid !== '') {
            $cached = Cache::sessionGet('srs.' . $uid);
            if (is_array($cached)) {
                foreach ($cached as $c) {
                    if (($c['id'] ?? '') === $id) {
                        return $c;
                    }
                }
            }
        }
        $row = $this->client->findOne('srs_cards', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateSrsCard($row) : null;
    }

    public function findSrsBySource(string $userId, string $sourceType, string $sourceId): ?array
    {
        foreach ($this->srsCardsForUser($userId) as $c) {
            if (($c['source_type'] ?? '') === $sourceType && ($c['source_id'] ?? '') === $sourceId) {
                return $c;
            }
        }
        return null;
    }

    public function upsertSrsCard(array $card): array
    {
        $deckId = isset($card['deck_id']) && $card['deck_id'] !== '' ? (string) $card['deck_id'] : null;
        $lastRating = isset($card['last_rating']) && $card['last_rating'] !== '' ? (string) $card['last_rating'] : null;
        $lastReviewedAt = isset($card['last_reviewed_at']) && $card['last_reviewed_at'] !== '' ? (string) $card['last_reviewed_at'] : null;
        $userId = (string) ($card['user_id'] ?? '');

        $row = $this->client->upsert('srs_cards', [
            'id' => (string) ($card['id'] ?? id_generate('srs')),
            'user_id' => $userId,
            'source_type' => (string) ($card['source_type'] ?? 'system_vocab'),
            'source_id' => (string) ($card['source_id'] ?? ''),
            'deck_id' => $deckId,
            'language_code' => (string) ($card['language_code'] ?? 'en'),
            'language_label' => (string) ($card['language_label'] ?? 'Tiếng Anh'),
            'text_direction' => (string) ($card['text_direction'] ?? 'ltr'),
            'term' => (string) ($card['term'] ?? ''),
            'reading' => (string) ($card['reading'] ?? ''),
            'meaning' => (string) ($card['meaning'] ?? ''),
            'example_sentence' => (string) ($card['example_sentence'] ?? ''),
            'example_translation' => (string) ($card['example_translation'] ?? ''),
            'repetitions' => (int) ($card['repetitions'] ?? 0),
            'interval_days' => (int) ($card['interval_days'] ?? 0),
            'ease_factor' => (float) ($card['ease_factor'] ?? 2.5),
            'lapses' => (int) ($card['lapses'] ?? 0),
            'review_count' => (int) ($card['review_count'] ?? 0),
            'last_rating' => $lastRating,
            'last_reviewed_at' => $lastReviewedAt,
            'next_review_at' => (string) ($card['next_review_at'] ?? now_iso()),
        ], 'id');

        if ($userId !== '') {
            Cache::sessionForget('srs.' . $userId);
        }
        return $this->hydrateSrsCard($row);
    }

    public function deleteSrsCardsByDeck(string $userId, string $deckId): void
    {
        $this->client->delete('srs_cards', [
            'user_id' => SupabaseClient::eq($userId),
            'deck_id' => SupabaseClient::eq($deckId),
        ]);
        Cache::sessionForget('srs.' . $userId);
    }

    // -------------------------------------------------------------------------
    // Reading, Dictation & IPA
    // -------------------------------------------------------------------------

    public function allReadingPassages(): array
    {
        return Cache::remember('learn.reading', self::SHARED_TTL, function (): array {
            $rows = $this->client->select('reading_passages', ['order' => 'id.asc']);
            return array_map([$this, 'hydrateReadingPassage'], $rows);
        });
    }

    public function findReadingPassage(string $id): ?array
    {
        foreach ($this->allReadingPassages() as $item) {
            if (($item['id'] ?? '') === $id) {
                return $item;
            }
        }
        return null;
    }

    public function allDictationTracks(): array
    {
        return Cache::remember('learn.dictation', self::SHARED_TTL, function (): array {
            return $this->client->select('dictation_tracks', ['order' => 'id.asc']);
        });
    }

    public function allIpaChart(): array
    {
        return Cache::remember('learn.ipa', self::SHARED_TTL, function (): array {
            $rows = $this->client->select('ipa_chart', ['order' => 'order_index.asc,id.asc']);
            foreach ($rows as &$row) {
                $row['order_index'] = (int) ($row['order_index'] ?? 1);
            }
            unset($row);
            return $rows;
        });
    }

    // -------------------------------------------------------------------------
    // Hydrators
    // -------------------------------------------------------------------------

    private function hydrateProgress(array $row): array
    {
        $row['best_accuracy'] = (int) ($row['best_accuracy'] ?? 0);
        $row['attempts'] = (int) ($row['attempts'] ?? 0);
        $row['legendary_completed'] = (bool) ($row['legendary_completed'] ?? false);
        return $row;
    }

    private function hydrateMistake(array $row): array
    {
        $row['wrong_count'] = (int) ($row['wrong_count'] ?? 1);
        $row['resolved'] = (bool) ($row['resolved'] ?? false);
        return $row;
    }

    private function hydrateSystemVocab(array $row): array
    {
        $row['weak_score'] = (int) ($row['weak_score'] ?? 0);
        $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
        return $row;
    }

    private function hydrateSrsCard(array $row): array
    {
        $row['repetitions'] = (int) ($row['repetitions'] ?? 0);
        $row['interval_days'] = (int) ($row['interval_days'] ?? 0);
        $row['ease_factor'] = (float) ($row['ease_factor'] ?? 2.5);
        $row['lapses'] = (int) ($row['lapses'] ?? 0);
        $row['review_count'] = (int) ($row['review_count'] ?? 0);
        return $row;
    }

    private function hydrateReadingPassage(array $row): array
    {
        $row['paragraphs'] = is_array($row['paragraphs'] ?? null) ? $row['paragraphs'] : [];
        $row['dictionary'] = is_array($row['dictionary'] ?? null) ? $row['dictionary'] : [];
        return $row;
    }
}

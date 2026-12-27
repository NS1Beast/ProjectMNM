<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\SupabaseClient;
use App\Repositories\Contracts\LearningRepositoryInterface;

final class SupabaseLearningRepository implements LearningRepositoryInterface
{
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    // -------------------------------------------------------------------------
    // User Progress
    // -------------------------------------------------------------------------

    public function progressForUser(string $userId): array
    {
        $rows = $this->client->select('user_progress', [
            'user_id' => SupabaseClient::eq($userId),
            'order' => 'updated_at.asc',
        ]);
        return array_map([$this, 'hydrateProgress'], $rows);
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

        return $this->hydrateProgress($row);
    }

    // -------------------------------------------------------------------------
    // User Mistakes
    // -------------------------------------------------------------------------

    public function mistakesForUser(string $userId, bool $onlyUnresolved = false): array
    {
        $query = [
            'user_id' => SupabaseClient::eq($userId),
            'order' => 'updated_at.desc,id.asc',
        ];
        if ($onlyUnresolved) {
            $query['resolved'] = 'eq.false';
        }
        $rows = $this->client->select('user_mistakes', $query);
        return array_map([$this, 'hydrateMistake'], $rows);
    }

    public function recordMistake(string $userId, string $exerciseId, string $submittedAnswer): array
    {
        $now = now_iso();
        $existing = $this->client->findOne('user_mistakes', [
            'user_id' => SupabaseClient::eq($userId),
            'exercise_id' => SupabaseClient::eq($exerciseId),
        ]);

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
        return $row !== null ? $this->hydrateMistake($row) : null;
    }

    // -------------------------------------------------------------------------
    // System Vocab
    // -------------------------------------------------------------------------

    public function allSystemVocab(): array
    {
        $rows = $this->client->select('system_vocab', ['order' => 'id.asc']);
        return array_map([$this, 'hydrateSystemVocab'], $rows);
    }

    public function findSystemVocab(string $id): ?array
    {
        $row = $this->client->findOne('system_vocab', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateSystemVocab($row) : null;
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
        return $this->hydrateSystemVocab($row);
    }

    // -------------------------------------------------------------------------
    // SRS SM-2 Cards
    // -------------------------------------------------------------------------

    public function srsCardsForUser(string $userId): array
    {
        $rows = $this->client->select('srs_cards', [
            'user_id' => SupabaseClient::eq($userId),
            'order' => 'next_review_at.asc,id.asc',
        ]);
        return array_map([$this, 'hydrateSrsCard'], $rows);
    }

    public function findSrsCard(string $id): ?array
    {
        $row = $this->client->findOne('srs_cards', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateSrsCard($row) : null;
    }

    public function findSrsBySource(string $userId, string $sourceType, string $sourceId): ?array
    {
        $row = $this->client->findOne('srs_cards', [
            'user_id' => SupabaseClient::eq($userId),
            'source_type' => SupabaseClient::eq($sourceType),
            'source_id' => SupabaseClient::eq($sourceId),
        ]);
        return $row !== null ? $this->hydrateSrsCard($row) : null;
    }

    public function upsertSrsCard(array $card): array
    {
        $deckId = isset($card['deck_id']) && $card['deck_id'] !== '' ? (string) $card['deck_id'] : null;
        $lastRating = isset($card['last_rating']) && $card['last_rating'] !== '' ? (string) $card['last_rating'] : null;
        $lastReviewedAt = isset($card['last_reviewed_at']) && $card['last_reviewed_at'] !== '' ? (string) $card['last_reviewed_at'] : null;

        $row = $this->client->upsert('srs_cards', [
            'id' => (string) ($card['id'] ?? id_generate('srs')),
            'user_id' => (string) ($card['user_id'] ?? ''),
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

        return $this->hydrateSrsCard($row);
    }

    public function deleteSrsCardsByDeck(string $userId, string $deckId): void
    {
        $this->client->delete('srs_cards', [
            'user_id' => SupabaseClient::eq($userId),
            'deck_id' => SupabaseClient::eq($deckId),
        ]);
    }

    // -------------------------------------------------------------------------
    // Reading, Dictation & IPA
    // -------------------------------------------------------------------------

    public function allReadingPassages(): array
    {
        $rows = $this->client->select('reading_passages', ['order' => 'id.asc']);
        return array_map([$this, 'hydrateReadingPassage'], $rows);
    }

    public function findReadingPassage(string $id): ?array
    {
        $row = $this->client->findOne('reading_passages', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateReadingPassage($row) : null;
    }

    public function allDictationTracks(): array
    {
        return $this->client->select('dictation_tracks', ['order' => 'id.asc']);
    }

    public function allIpaChart(): array
    {
        $rows = $this->client->select('ipa_chart', ['order' => 'order_index.asc,id.asc']);
        foreach ($rows as &$row) {
            $row['order_index'] = (int) ($row['order_index'] ?? 1);
        }
        unset($row);
        return $rows;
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

<?php

declare(strict_types=1);

namespace App\Repositories\Postgres;

use App\Core\Database;
use App\Repositories\Contracts\LearningRepositoryInterface;
use PDO;

final class PostgresLearningRepository implements LearningRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    // -------------------------------------------------------------------------
    // User Progress
    // -------------------------------------------------------------------------

    public function progressForUser(string $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.user_progress WHERE user_id = :user_id ORDER BY updated_at ASC');
        $stmt->execute([':user_id' => $userId]);
        return array_map([$this, 'hydrateProgress'], $stmt->fetchAll());
    }

    public function upsertLessonProgress(string $userId, string $lessonId, array $data): array
    {
        Database::ensureUserExists($userId);

        $existingStmt = $this->pdo->prepare(
            'SELECT * FROM public.user_progress WHERE user_id = :user_id AND lesson_id = :lesson_id LIMIT 1'
        );
        $existingStmt->execute([':user_id' => $userId, ':lesson_id' => $lessonId]);
        $existing = $existingStmt->fetch();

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
            is_array($existing) ? $this->hydrateProgress($existing) : [],
            $data,
            ['updated_at' => now_iso()]
        );

        $stmt = $this->pdo->prepare(
            'INSERT INTO public.user_progress (
                id, user_id, lesson_id, status, best_accuracy, attempts, legendary_completed, updated_at
            ) VALUES (
                :id, :user_id, :lesson_id, :status, :best_accuracy, :attempts, :legendary_completed, :updated_at
            )
            ON CONFLICT (user_id, lesson_id) DO UPDATE SET
                status = EXCLUDED.status,
                best_accuracy = EXCLUDED.best_accuracy,
                attempts = EXCLUDED.attempts,
                legendary_completed = EXCLUDED.legendary_completed,
                updated_at = EXCLUDED.updated_at
            RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) $merged['id'],
            ':user_id' => $userId,
            ':lesson_id' => $lessonId,
            ':status' => (string) ($merged['status'] ?? 'unlocked'),
            ':best_accuracy' => (int) ($merged['best_accuracy'] ?? 0),
            ':attempts' => (int) ($merged['attempts'] ?? 0),
            ':legendary_completed' => Database::toBool($merged['legendary_completed'] ?? false),
            ':updated_at' => (string) $merged['updated_at'],
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateProgress($row) : $merged;
    }

    // -------------------------------------------------------------------------
    // User Mistakes
    // -------------------------------------------------------------------------

    public function mistakesForUser(string $userId, bool $onlyUnresolved = false): array
    {
        $sql = 'SELECT * FROM public.user_mistakes WHERE user_id = :user_id';
        if ($onlyUnresolved) {
            $sql .= ' AND resolved = FALSE';
        }
        $sql .= ' ORDER BY updated_at DESC, id ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return array_map([$this, 'hydrateMistake'], $stmt->fetchAll());
    }

    public function recordMistake(string $userId, string $exerciseId, string $submittedAnswer): array
    {
        Database::ensureUserExists($userId);
        $now = now_iso();

        $stmt = $this->pdo->prepare(
            'INSERT INTO public.user_mistakes (
                id, user_id, exercise_id, wrong_count, last_wrong_answer, resolved, resolved_at, created_at, updated_at
            ) VALUES (
                :id, :user_id, :exercise_id, 1, :last_wrong_answer, FALSE, NULL, :created_at, :updated_at
            )
            ON CONFLICT (user_id, exercise_id) DO UPDATE SET
                wrong_count = public.user_mistakes.wrong_count + 1,
                last_wrong_answer = EXCLUDED.last_wrong_answer,
                resolved = FALSE,
                resolved_at = NULL,
                updated_at = EXCLUDED.updated_at
            RETURNING *'
        );
        $stmt->execute([
            ':id' => id_generate('mst'),
            ':user_id' => $userId,
            ':exercise_id' => $exerciseId,
            ':last_wrong_answer' => $submittedAnswer,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateMistake($row) : [];
    }

    public function resolveMistake(string $mistakeId): ?array
    {
        $now = now_iso();
        $stmt = $this->pdo->prepare(
            'UPDATE public.user_mistakes
             SET resolved = TRUE, resolved_at = :resolved_at, updated_at = :updated_at
             WHERE id = :id
             RETURNING *'
        );
        $stmt->execute([
            ':id' => $mistakeId,
            ':resolved_at' => $now,
            ':updated_at' => $now,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateMistake($row) : null;
    }

    // -------------------------------------------------------------------------
    // System Vocab
    // -------------------------------------------------------------------------

    public function allSystemVocab(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.system_vocab ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map([$this, 'hydrateSystemVocab'], $rows);
    }

    public function findSystemVocab(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.system_vocab WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateSystemVocab($row) : null;
    }

    public function createSystemVocab(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.system_vocab (
                id, term, reading, part_of_speech, meaning, cefr_level,
                example_sentence, example_translation, weak_score, audio_url, tags
            ) VALUES (
                :id, :term, :reading, :part_of_speech, :meaning, :cefr_level,
                :example_sentence, :example_translation, :weak_score, :audio_url, :tags::jsonb
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('sv')),
            ':term' => (string) ($data['term'] ?? ''),
            ':reading' => (string) ($data['reading'] ?? ''),
            ':part_of_speech' => (string) ($data['part_of_speech'] ?? 'danh từ'),
            ':meaning' => (string) ($data['meaning'] ?? ''),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            ':example_sentence' => (string) ($data['example_sentence'] ?? ''),
            ':example_translation' => (string) ($data['example_translation'] ?? ''),
            ':weak_score' => (int) ($data['weak_score'] ?? 0),
            ':audio_url' => (string) ($data['audio_url'] ?? ''),
            ':tags' => Database::toJson($data['tags'] ?? []),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateSystemVocab($row) : $data;
    }

    // -------------------------------------------------------------------------
    // SRS SM-2 Cards
    // -------------------------------------------------------------------------

    public function srsCardsForUser(string $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.srs_cards WHERE user_id = :user_id ORDER BY next_review_at ASC, id ASC');
        $stmt->execute([':user_id' => $userId]);
        return array_map([$this, 'hydrateSrsCard'], $stmt->fetchAll());
    }

    public function findSrsCard(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.srs_cards WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateSrsCard($row) : null;
    }

    public function findSrsBySource(string $userId, string $sourceType, string $sourceId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM public.srs_cards WHERE user_id = :user_id AND source_type = :source_type AND source_id = :source_id LIMIT 1'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':source_type' => $sourceType,
            ':source_id' => $sourceId,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateSrsCard($row) : null;
    }

    public function upsertSrsCard(array $card): array
    {
        $userId = (string) ($card['user_id'] ?? '');
        Database::ensureUserExists($userId);

        $deckId = isset($card['deck_id']) && $card['deck_id'] !== '' ? (string) $card['deck_id'] : null;
        $lastRating = isset($card['last_rating']) && $card['last_rating'] !== '' ? (string) $card['last_rating'] : null;
        $lastReviewedAt = isset($card['last_reviewed_at']) && $card['last_reviewed_at'] !== '' ? (string) $card['last_reviewed_at'] : null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO public.srs_cards (
                id, user_id, source_type, source_id, deck_id,
                language_code, language_label, text_direction,
                term, reading, meaning, example_sentence, example_translation,
                repetitions, interval_days, ease_factor, lapses, review_count,
                last_rating, last_reviewed_at, next_review_at
            ) VALUES (
                :id, :user_id, :source_type, :source_id, :deck_id,
                :language_code, :language_label, :text_direction,
                :term, :reading, :meaning, :example_sentence, :example_translation,
                :repetitions, :interval_days, :ease_factor, :lapses, :review_count,
                :last_rating, :last_reviewed_at, :next_review_at
            )
            ON CONFLICT (id) DO UPDATE SET
                deck_id = EXCLUDED.deck_id,
                language_code = EXCLUDED.language_code,
                language_label = EXCLUDED.language_label,
                text_direction = EXCLUDED.text_direction,
                term = EXCLUDED.term,
                reading = EXCLUDED.reading,
                meaning = EXCLUDED.meaning,
                example_sentence = EXCLUDED.example_sentence,
                example_translation = EXCLUDED.example_translation,
                repetitions = EXCLUDED.repetitions,
                interval_days = EXCLUDED.interval_days,
                ease_factor = EXCLUDED.ease_factor,
                lapses = EXCLUDED.lapses,
                review_count = EXCLUDED.review_count,
                last_rating = EXCLUDED.last_rating,
                last_reviewed_at = EXCLUDED.last_reviewed_at,
                next_review_at = EXCLUDED.next_review_at
            RETURNING *'
        );

        $stmt->execute([
            ':id' => (string) ($card['id'] ?? id_generate('srs')),
            ':user_id' => $userId,
            ':source_type' => (string) ($card['source_type'] ?? 'system_vocab'),
            ':source_id' => (string) ($card['source_id'] ?? ''),
            ':deck_id' => $deckId,
            ':language_code' => (string) ($card['language_code'] ?? 'en'),
            ':language_label' => (string) ($card['language_label'] ?? 'Tiếng Anh'),
            ':text_direction' => (string) ($card['text_direction'] ?? 'ltr'),
            ':term' => (string) ($card['term'] ?? ''),
            ':reading' => (string) ($card['reading'] ?? ''),
            ':meaning' => (string) ($card['meaning'] ?? ''),
            ':example_sentence' => (string) ($card['example_sentence'] ?? ''),
            ':example_translation' => (string) ($card['example_translation'] ?? ''),
            ':repetitions' => (int) ($card['repetitions'] ?? 0),
            ':interval_days' => (int) ($card['interval_days'] ?? 0),
            ':ease_factor' => (float) ($card['ease_factor'] ?? 2.5),
            ':lapses' => (int) ($card['lapses'] ?? 0),
            ':review_count' => (int) ($card['review_count'] ?? 0),
            ':last_rating' => $lastRating,
            ':last_reviewed_at' => $lastReviewedAt,
            ':next_review_at' => (string) ($card['next_review_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateSrsCard($row) : $card;
    }

    public function deleteSrsCardsByDeck(string $userId, string $deckId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM public.srs_cards WHERE user_id = :user_id AND deck_id = :deck_id');
        $stmt->execute([':user_id' => $userId, ':deck_id' => $deckId]);
    }

    // -------------------------------------------------------------------------
    // Reading, Dictation & IPA
    // -------------------------------------------------------------------------

    public function allReadingPassages(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.reading_passages ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map([$this, 'hydrateReadingPassage'], $rows);
    }

    public function findReadingPassage(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.reading_passages WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateReadingPassage($row) : null;
    }

    public function allDictationTracks(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.dictation_tracks ORDER BY id ASC');
        return $stmt ? $stmt->fetchAll() : [];
    }

    public function allIpaChart(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, order_index, symbol, "group", example, ipa_word, tip, contrast
             FROM public.ipa_chart
             ORDER BY order_index ASC, id ASC'
        );
        $rows = $stmt ? $stmt->fetchAll() : [];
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
        $row['tags'] = Database::fromJson($row['tags'] ?? []);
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
        $row['paragraphs'] = Database::fromJson($row['paragraphs'] ?? []);
        $row['dictionary'] = Database::fromJson($row['dictionary'] ?? []);
        return $row;
    }
}

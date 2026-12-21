<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\LearningRepositoryInterface;

final class JsonSessionLearningRepository implements LearningRepositoryInterface
{
    public function progressForUser(string $userId): array
    {
        return array_values(array_filter(
            SessionStore::table('user_progress'),
            static fn (array $p): bool => ($p['user_id'] ?? '') === $userId
        ));
    }

    public function upsertLessonProgress(string $userId, string $lessonId, array $data): array
    {
        $rows = SessionStore::table('user_progress');
        foreach ($rows as $idx => $row) {
            if (($row['user_id'] ?? '') === $userId && ($row['lesson_id'] ?? '') === $lessonId) {
                $rows[$idx] = array_merge($row, $data, ['updated_at' => now_iso()]);
                SessionStore::replaceTable('user_progress', $rows);
                return $rows[$idx];
            }
        }

        $record = array_merge([
            'id' => id_generate('prog'),
            'user_id' => $userId,
            'lesson_id' => $lessonId,
            'status' => 'unlocked',
            'best_accuracy' => 0,
            'attempts' => 0,
            'legendary_completed' => false,
            'updated_at' => now_iso(),
        ], $data);
        return SessionStore::insert('user_progress', $record);
    }

    public function mistakesForUser(string $userId, bool $onlyUnresolved = false): array
    {
        return array_values(array_filter(
            SessionStore::table('user_mistakes'),
            static function (array $m) use ($userId, $onlyUnresolved): bool {
                if (($m['user_id'] ?? '') !== $userId) {
                    return false;
                }
                return $onlyUnresolved ? empty($m['resolved']) : true;
            }
        ));
    }

    public function recordMistake(string $userId, string $exerciseId, string $submittedAnswer): array
    {
        $rows = SessionStore::table('user_mistakes');
        foreach ($rows as $idx => $row) {
            if (($row['user_id'] ?? '') === $userId && ($row['exercise_id'] ?? '') === $exerciseId) {
                $rows[$idx]['wrong_count'] = ((int) ($row['wrong_count'] ?? 1)) + 1;
                $rows[$idx]['last_wrong_answer'] = $submittedAnswer;
                $rows[$idx]['resolved'] = false;
                $rows[$idx]['updated_at'] = now_iso();
                SessionStore::replaceTable('user_mistakes', $rows);
                return $rows[$idx];
            }
        }

        return SessionStore::insert('user_mistakes', [
            'id' => id_generate('mst'),
            'user_id' => $userId,
            'exercise_id' => $exerciseId,
            'wrong_count' => 1,
            'last_wrong_answer' => $submittedAnswer,
            'resolved' => false,
            'created_at' => now_iso(),
            'updated_at' => now_iso(),
        ]);
    }

    public function resolveMistake(string $mistakeId): ?array
    {
        return SessionStore::update('user_mistakes', $mistakeId, [
            'resolved' => true,
            'resolved_at' => now_iso(),
            'updated_at' => now_iso(),
        ]);
    }

    public function allSystemVocab(): array
    {
        return SessionStore::table('system_vocab');
    }

    public function findSystemVocab(string $id): ?array
    {
        return SessionStore::find('system_vocab', $id);
    }

    public function createSystemVocab(array $data): array
    {
        return SessionStore::insert('system_vocab', $data);
    }

    public function srsCardsForUser(string $userId): array
    {
        return array_values(array_filter(
            SessionStore::table('srs_cards'),
            static fn (array $c): bool => ($c['user_id'] ?? '') === $userId
        ));
    }

    public function findSrsCard(string $id): ?array
    {
        return SessionStore::find('srs_cards', $id);
    }

    public function findSrsBySource(string $userId, string $sourceType, string $sourceId): ?array
    {
        foreach ($this->srsCardsForUser($userId) as $card) {
            if (($card['source_type'] ?? '') === $sourceType && ($card['source_id'] ?? '') === $sourceId) {
                return $card;
            }
        }
        return null;
    }

    public function upsertSrsCard(array $card): array
    {
        $rows = SessionStore::table('srs_cards');
        foreach ($rows as $idx => $existing) {
            if (($existing['id'] ?? '') === ($card['id'] ?? '')) {
                $rows[$idx] = array_merge($existing, $card);
                SessionStore::replaceTable('srs_cards', $rows);
                return $rows[$idx];
            }
        }
        return SessionStore::insert('srs_cards', $card);
    }

    public function deleteSrsCardsByDeck(string $userId, string $deckId): void
    {
        $rows = SessionStore::table('srs_cards');
        $filtered = array_values(array_filter(
            $rows,
            static fn (array $c): bool => !(($c['user_id'] ?? '') === $userId && ($c['deck_id'] ?? null) === $deckId)
        ));
        SessionStore::replaceTable('srs_cards', $filtered);
    }

    public function allReadingPassages(): array
    {
        return SessionStore::table('reading_passages');
    }

    public function findReadingPassage(string $id): ?array
    {
        return SessionStore::find('reading_passages', $id);
    }

    public function allDictationTracks(): array
    {
        return SessionStore::table('dictation_tracks');
    }

    public function allIpaChart(): array
    {
        return SessionStore::table('ipa_chart');
    }
}

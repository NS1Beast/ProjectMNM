<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\SupabaseClient;
use App\Repositories\Contracts\SocialRepositoryInterface;

final class SupabaseSocialRepository implements SocialRepositoryInterface
{
    private SupabaseClient $client;
    private static ?array $socialCache = null;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public static function clearCache(): void
    {
        self::$socialCache = null;
    }

    public function getSocialState(): array
    {
        if (self::$socialCache !== null) {
            return self::$socialCache;
        }
        $row = $this->client->findOne('social', ['id' => SupabaseClient::eq('global')]);
        if ($row === null) {
            self::$socialCache = [
                'current_tier_code' => 'diamond',
                'diamond_tournament' => [],
                'league_members' => [],
                'friends' => [],
                'friend_quest' => [],
            ];
            return self::$socialCache;
        }
        self::$socialCache = [
            'id' => (string) ($row['id'] ?? 'global'),
            'current_tier_code' => (string) ($row['current_tier_code'] ?? 'diamond'),
            'diamond_tournament' => is_array($row['diamond_tournament'] ?? null) ? $row['diamond_tournament'] : [],
            'league_members' => is_array($row['league_members'] ?? null) ? $row['league_members'] : [],
            'friends' => is_array($row['friends'] ?? null) ? $row['friends'] : [],
            'friend_quest' => is_array($row['friend_quest'] ?? null) ? $row['friend_quest'] : [],
        ];
        return self::$socialCache;
    }

    public function saveSocialState(array $state): void
    {
        $this->client->upsert('social', [
            'id' => 'global',
            'current_tier_code' => (string) ($state['current_tier_code'] ?? 'diamond'),
            'diamond_tournament' => is_array($state['diamond_tournament'] ?? null) ? $state['diamond_tournament'] : new \stdClass(),
            'league_members' => is_array($state['league_members'] ?? null) ? array_values($state['league_members']) : [],
            'friends' => is_array($state['friends'] ?? null) ? array_values($state['friends']) : [],
            'friend_quest' => is_array($state['friend_quest'] ?? null) ? $state['friend_quest'] : new \stdClass(),
            'updated_at' => now_iso(),
        ], 'id');
        self::clearCache();
    }

    public function commentsForExercise(string $exerciseId): array
    {
        return $this->client->select('comments', [
            'exercise_id' => SupabaseClient::eq($exerciseId),
            'order' => 'created_at.asc,id.asc',
        ]);
    }

    public function addComment(array $data): array
    {
        $parentId = isset($data['parent_id']) && $data['parent_id'] !== '' ? (string) $data['parent_id'] : null;
        return $this->client->insert('comments', [
            'id' => (string) ($data['id'] ?? id_generate('cmt')),
            'exercise_id' => (string) ($data['exercise_id'] ?? ''),
            'parent_id' => $parentId,
            'user_id' => (string) ($data['user_id'] ?? ''),
            'user_name' => (string) ($data['user_name'] ?? 'Học viên'),
            'user_avatar' => (string) ($data['user_avatar'] ?? '🦉'),
            'body' => (string) ($data['body'] ?? ''),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
    }

    public function allErrorReports(): array
    {
        return $this->client->select('error_reports', [
            'order' => 'created_at.desc,id.asc',
        ]);
    }

    public function addErrorReport(array $data): array
    {
        $now = (string) ($data['created_at'] ?? now_iso());
        return $this->client->insert('error_reports', [
            'id' => (string) ($data['id'] ?? id_generate('rep')),
            'exercise_id' => (string) ($data['exercise_id'] ?? ''),
            'user_id' => (string) ($data['user_id'] ?? ''),
            'user_name' => (string) ($data['user_name'] ?? 'Học viên'),
            'reason' => (string) ($data['reason'] ?? ''),
            'detail' => (string) ($data['detail'] ?? ''),
            'status' => in_array($data['status'] ?? 'open', ['open', 'resolved'], true) ? $data['status'] : 'open',
            'admin_note' => (string) ($data['admin_note'] ?? ''),
            'created_at' => $now,
            'updated_at' => (string) ($data['updated_at'] ?? $now),
        ]);
    }

    public function updateErrorReport(string $id, array $changes): ?array
    {
        $payload = [];
        foreach (['status', 'admin_note', 'updated_at'] as $col) {
            if (array_key_exists($col, $changes)) {
                $payload[$col] = (string) $changes[$col];
            }
        }
        return $this->client->update('error_reports', ['id' => SupabaseClient::eq($id)], $payload);
    }
}

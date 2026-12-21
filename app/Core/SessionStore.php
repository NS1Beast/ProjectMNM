<?php

declare(strict_types=1);

namespace App\Core;

final class SessionStore
{
    private const DB_KEY = 'engplay_db';
    private const VERSION_KEY = 'engplay_schema_version';

    /** @var string[] */
    private const TABLES = [
        'users',
        'units',
        'lessons',
        'exercises',
        'grammar_rules',
        'system_vocab',
        'custom_decks',
        'custom_cards',
        'srs_cards',
        'user_progress',
        'user_mistakes',
        'reading_passages',
        'dictation_tracks',
        'ipa_chart',
        'stories',
        'radio_episodes',
        'adventures',
        'social',
        'comments',
        'error_reports',
    ];

    public static function boot(): void
    {
        $expectedVersion = (string) app_config('schema_version', '1.0');
        if (
            !isset($_SESSION[self::DB_KEY])
            || !is_array($_SESSION[self::DB_KEY])
            || ($_SESSION[self::VERSION_KEY] ?? '') !== $expectedVersion
        ) {
            self::reset(false);
        }
    }

    public static function reset(bool $keepAuth = true): void
    {
        $currentUserId = $keepAuth ? ($_SESSION['auth_user_id'] ?? null) : null;
        $seedDir = app_base_dir() . '/storage/seed/';
        $db = [];

        foreach (self::TABLES as $table) {
            $path = $seedDir . $table . '.json';
            if (is_file($path)) {
                $decoded = json_decode((string) file_get_contents($path), true);
                $db[$table] = is_array($decoded) ? $decoded : [];
            } else {
                $db[$table] = [];
            }
        }

        $_SESSION[self::DB_KEY] = $db;
        $_SESSION[self::VERSION_KEY] = (string) app_config('schema_version', '1.0');

        if ($keepAuth && $currentUserId !== null) {
            $exists = false;
            foreach ($db['users'] as $u) {
                if (($u['id'] ?? null) === $currentUserId) {
                    $exists = true;
                    break;
                }
            }
            $_SESSION['auth_user_id'] = $exists ? $currentUserId : ($db['users'][0]['id'] ?? null);
        }
    }

    public static function table(string $table): array
    {
        self::boot();
        return $_SESSION[self::DB_KEY][$table] ?? [];
    }

    public static function replaceTable(string $table, array $rows): void
    {
        self::boot();
        $_SESSION[self::DB_KEY][$table] = $rows;
    }

    public static function find(string $table, string $id): ?array
    {
        foreach (self::table($table) as $row) {
            if (($row['id'] ?? null) === $id) {
                return $row;
            }
        }
        return null;
    }

    public static function insert(string $table, array $row): array
    {
        self::boot();
        $_SESSION[self::DB_KEY][$table][] = $row;
        return $row;
    }

    public static function update(string $table, string $id, array $changes): ?array
    {
        self::boot();
        $rows = $_SESSION[self::DB_KEY][$table] ?? [];
        foreach ($rows as $idx => $row) {
            if (($row['id'] ?? null) === $id) {
                $rows[$idx] = array_merge($row, $changes);
                $_SESSION[self::DB_KEY][$table] = $rows;
                return $rows[$idx];
            }
        }
        return null;
    }

    public static function delete(string $table, string $id): bool
    {
        self::boot();
        $rows = $_SESSION[self::DB_KEY][$table] ?? [];
        $filtered = array_values(array_filter($rows, static fn (array $r): bool => ($r['id'] ?? null) !== $id));
        if (count($filtered) === count($rows)) {
            return false;
        }
        $_SESSION[self::DB_KEY][$table] = $filtered;
        return true;
    }
}

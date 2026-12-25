<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Env;
use App\Repositories\Contracts\ContextRepositoryInterface;
use App\Repositories\Contracts\CurriculumRepositoryInterface;
use App\Repositories\Contracts\CustomDeckRepositoryInterface;
use App\Repositories\Contracts\LearningRepositoryInterface;
use App\Repositories\Contracts\SocialRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\JsonSession\JsonSessionContextRepository;
use App\Repositories\JsonSession\JsonSessionCurriculumRepository;
use App\Repositories\JsonSession\JsonSessionCustomDeckRepository;
use App\Repositories\JsonSession\JsonSessionLearningRepository;
use App\Repositories\JsonSession\JsonSessionSocialRepository;
use App\Repositories\JsonSession\JsonSessionUserRepository;
use App\Repositories\Postgres\PostgresContextRepository;
use App\Repositories\Postgres\PostgresCurriculumRepository;
use App\Repositories\Postgres\PostgresCustomDeckRepository;
use App\Repositories\Postgres\PostgresLearningRepository;

/**
 * Điểm lắp ráp Repository duy nhất.
 * Phần 1: 4 Repository học tập cốt lõi (Curriculum, Learning, CustomDeck, Context) chạy trên PostgreSQL/Supabase.
 * Phần 2 có thể tiếp tục gắn PostgresUserRepository & PostgresSocialRepository tại đây.
 */
final class RepositoryFactory
{
    public static function usePostgres(): bool
    {
        $driver = strtolower(trim((string) Env::get('DB_CONNECTION', 'auto')));
        if (in_array($driver, ['session', 'json'], true)) {
            return false;
        }
        if (in_array($driver, ['pgsql', 'postgres', 'postgresql', 'supabase'], true)) {
            return true;
        }
        return Database::isConfigured();
    }

    public static function users(): UserRepositoryInterface
    {
        return new JsonSessionUserRepository();
    }

    public static function curriculum(): CurriculumRepositoryInterface
    {
        return self::usePostgres()
            ? new PostgresCurriculumRepository()
            : new JsonSessionCurriculumRepository();
    }

    public static function learning(): LearningRepositoryInterface
    {
        return self::usePostgres()
            ? new PostgresLearningRepository()
            : new JsonSessionLearningRepository();
    }

    public static function customDecks(): CustomDeckRepositoryInterface
    {
        return self::usePostgres()
            ? new PostgresCustomDeckRepository()
            : new JsonSessionCustomDeckRepository();
    }

    public static function context(): ContextRepositoryInterface
    {
        return self::usePostgres()
            ? new PostgresContextRepository()
            : new JsonSessionContextRepository();
    }

    public static function social(): SocialRepositoryInterface
    {
        return new JsonSessionSocialRepository();
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Env;
use App\Core\SupabaseClient;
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
use App\Repositories\Supabase\SupabaseContextRepository;
use App\Repositories\Supabase\SupabaseCurriculumRepository;
use App\Repositories\Supabase\SupabaseCustomDeckRepository;
use App\Repositories\Supabase\SupabaseLearningRepository;
use App\Repositories\Supabase\SupabaseSocialRepository;
use App\Repositories\Supabase\SupabaseUserRepository;

/**
 * Điểm lắp ráp Repository duy nhất của EngPlay.
 *
 * Chế độ DB_CONNECTION=auto (mặc định):
 *  1. 'supabase' (Supabase HTTPS REST API via cURL): tự động bật khi .env có SUPABASE_URL + SUPABASE_SECRET_KEY.
 *     Chạy ngay trên mọi máy Laragon/Windows mà không cần bật extension pdo_pgsql, kết nối đủ cả 6 Repository.
 *  2. 'pgsql' (PDO PostgreSQL trực tiếp): bật khi có DATABASE_URL + extension pdo_pgsql.
 *  3. 'session' (JsonSession): tự động lùi về khi thành viên mới pull repo về mà chưa tạo file .env.
 */
final class RepositoryFactory
{
    public static function driver(): string
    {
        $configured = strtolower(trim((string) Env::get('DB_CONNECTION', 'auto')));

        if (in_array($configured, ['session', 'json'], true)) {
            return 'session';
        }
        if (in_array($configured, ['supabase', 'rest'], true)) {
            return SupabaseClient::isConfigured() ? 'supabase' : 'session';
        }
        if (in_array($configured, ['pgsql', 'postgres', 'postgresql'], true)) {
            return 'pgsql';
        }

        // Chế độ auto: ưu tiên Supabase HTTPS REST -> PDO PostgreSQL -> JsonSession
        if (SupabaseClient::isConfigured()) {
            return 'supabase';
        }
        if (Database::isConfigured() && extension_loaded('pdo_pgsql')) {
            return 'pgsql';
        }
        return 'session';
    }

    public static function useSupabaseRest(): bool
    {
        return self::driver() === 'supabase';
    }

    public static function usePostgres(): bool
    {
        return self::driver() === 'pgsql';
    }

    public static function isCloudDriver(): bool
    {
        return in_array(self::driver(), ['supabase', 'pgsql'], true);
    }

    public static function driverLabel(): string
    {
        return match (self::driver()) {
            'supabase' => SupabaseClient::keyMode() === 'publishable'
                ? 'Supabase Cloud (RLS)'
                : 'Supabase Cloud',
            'pgsql' => 'PostgreSQL PDO',
            default => 'Phiên cục bộ',
        };
    }

    public static function users(): UserRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseUserRepository(),
            default => new JsonSessionUserRepository(),
        };
    }

    public static function curriculum(): CurriculumRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseCurriculumRepository(),
            'pgsql' => new PostgresCurriculumRepository(),
            default => new JsonSessionCurriculumRepository(),
        };
    }

    public static function learning(): LearningRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseLearningRepository(),
            'pgsql' => new PostgresLearningRepository(),
            default => new JsonSessionLearningRepository(),
        };
    }

    public static function customDecks(): CustomDeckRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseCustomDeckRepository(),
            'pgsql' => new PostgresCustomDeckRepository(),
            default => new JsonSessionCustomDeckRepository(),
        };
    }

    public static function context(): ContextRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseContextRepository(),
            'pgsql' => new PostgresContextRepository(),
            default => new JsonSessionContextRepository(),
        };
    }

    public static function social(): SocialRepositoryInterface
    {
        return match (self::driver()) {
            'supabase' => new SupabaseSocialRepository(),
            default => new JsonSessionSocialRepository(),
        };
    }
}

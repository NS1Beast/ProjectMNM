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
use App\Repositories\Contracts\StoreRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Postgres\PostgresContextRepository;
use App\Repositories\Postgres\PostgresCurriculumRepository;
use App\Repositories\Postgres\PostgresCustomDeckRepository;
use App\Repositories\Postgres\PostgresLearningRepository;
use App\Repositories\Supabase\SupabaseContextRepository;
use App\Repositories\Supabase\SupabaseCurriculumRepository;
use App\Repositories\Supabase\SupabaseCustomDeckRepository;
use App\Repositories\Supabase\SupabaseLearningRepository;
use App\Repositories\Supabase\SupabaseSocialRepository;
use App\Repositories\Supabase\SupabaseStoreRepository;
use App\Repositories\Supabase\SupabaseUserRepository;
use RuntimeException;

/**
 * Điểm lắp ráp Repository duy nhất của EngPlay (100% kết nối CSDL thật — không dùng dữ liệu ảo Session).
 *
 * Chế độ DB_CONNECTION=auto (mặc định):
 *  1. 'supabase' (Supabase HTTPS REST API via cURL): bật mặc định nhờ Publishable Key + RLS (config/supabase.php).
 *  2. 'pgsql' (PDO PostgreSQL trực tiếp): bật khi cấu hình DB_CONNECTION=pgsql + DATABASE_URL + extension pdo_pgsql.
 */
final class RepositoryFactory
{
    public static function driver(): string
    {
        $configured = strtolower(trim((string) Env::get('DB_CONNECTION', 'auto')));

        if (in_array($configured, ['pgsql', 'postgres', 'postgresql'], true)) {
            if (!Database::isConfigured() || !extension_loaded('pdo_pgsql')) {
                throw new RuntimeException('DB_CONNECTION=pgsql yêu cầu DATABASE_URL và extension pdo_pgsql.');
            }
            return 'pgsql';
        }

        if (SupabaseClient::isConfigured()) {
            return 'supabase';
        }

        if (Database::isConfigured() && extension_loaded('pdo_pgsql')) {
            return 'pgsql';
        }

        throw new RuntimeException('Chưa cấu hình kết nối Supabase hoặc PostgreSQL (cần PHP cURL + config/supabase.php).');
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
        return true;
    }

    public static function driverLabel(): string
    {
        return match (self::driver()) {
            'supabase' => SupabaseClient::keyMode() === 'publishable'
                ? 'Supabase Cloud (RLS)'
                : 'Supabase Cloud',
            'pgsql' => 'PostgreSQL PDO',
            default => 'Supabase Cloud',
        };
    }

    public static function users(): UserRepositoryInterface
    {
        return new SupabaseUserRepository();
    }

    public static function curriculum(): CurriculumRepositoryInterface
    {
        return match (self::driver()) {
            'pgsql' => new PostgresCurriculumRepository(),
            default => new SupabaseCurriculumRepository(),
        };
    }

    public static function learning(): LearningRepositoryInterface
    {
        return match (self::driver()) {
            'pgsql' => new PostgresLearningRepository(),
            default => new SupabaseLearningRepository(),
        };
    }

    public static function customDecks(): CustomDeckRepositoryInterface
    {
        return match (self::driver()) {
            'pgsql' => new PostgresCustomDeckRepository(),
            default => new SupabaseCustomDeckRepository(),
        };
    }

    public static function context(): ContextRepositoryInterface
    {
        return match (self::driver()) {
            'pgsql' => new PostgresContextRepository(),
            default => new SupabaseContextRepository(),
        };
    }

    public static function social(): SocialRepositoryInterface
    {
        return new SupabaseSocialRepository();
    }

    public static function store(): StoreRepositoryInterface
    {
        return new SupabaseStoreRepository();
    }
}

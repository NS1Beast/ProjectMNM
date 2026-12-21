<?php

declare(strict_types=1);

namespace App\Repositories;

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

/**
 * Điểm lắp ráp Repository duy nhất.
 * Khi chuyển sang PostgreSQL/Supabase, chỉ cần đổi các implementation tại đây.
 */
final class RepositoryFactory
{
    public static function users(): UserRepositoryInterface
    {
        return new JsonSessionUserRepository();
    }

    public static function curriculum(): CurriculumRepositoryInterface
    {
        return new JsonSessionCurriculumRepository();
    }

    public static function learning(): LearningRepositoryInterface
    {
        return new JsonSessionLearningRepository();
    }

    public static function customDecks(): CustomDeckRepositoryInterface
    {
        return new JsonSessionCustomDeckRepository();
    }

    public static function context(): ContextRepositoryInterface
    {
        return new JsonSessionContextRepository();
    }

    public static function social(): SocialRepositoryInterface
    {
        return new JsonSessionSocialRepository();
    }
}

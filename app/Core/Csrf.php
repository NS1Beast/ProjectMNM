<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(24));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function verify(Request $request): bool
    {
        $expected = (string) ($_SESSION[self::SESSION_KEY] ?? '');
        if ($expected === '') {
            return false;
        }
        $provided = (string) ($request->header('X-CSRF-TOKEN') ?? $request->input('_token', ''));
        return hash_equals($expected, $provided);
    }
}

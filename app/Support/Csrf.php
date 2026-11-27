<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/** Synchroniser-token CSRF, bound to the session (SR-07). */
final class Csrf
{
    private const KEY = '_nt_csrf';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = \bin2hex(\random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function check(?string $sent): bool
    {
        $have = $_SESSION[self::KEY] ?? '';
        return \is_string($sent) && $have !== '' && \hash_equals($have, $sent);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . Html::attr(self::token()) . '">';
    }
}

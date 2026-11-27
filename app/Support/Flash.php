<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/** One-shot session flash messages for the PRG pattern. */
final class Flash
{
    private const KEY = '_nt_flash';

    public static function set(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    /** @return array<int,array{type:string,message:string}> */
    public static function pull(): array
    {
        $m = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);
        return $m;
    }
}

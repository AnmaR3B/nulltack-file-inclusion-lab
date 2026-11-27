<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/**
 * Absolute paths, built from the project root only. Never from request data.
 * Using __DIR__ keeps everything correct on Windows and Linux alike.
 */
final class Paths
{
    public static function root(string $rel = ''): string
    {
        $root = \dirname(__DIR__, 2); // app/Support -> project root
        return $rel === '' ? $root : $root . \DIRECTORY_SEPARATOR . self::norm($rel);
    }

    public static function storage(string $rel = ''): string
    {
        return self::root('storage' . ($rel === '' ? '' : \DIRECTORY_SEPARATOR . self::norm($rel)));
    }

    public static function modules(string $rel = ''): string
    {
        return self::root('modules' . ($rel === '' ? '' : \DIRECTORY_SEPARATOR . self::norm($rel)));
    }

    private static function norm(string $rel): string
    {
        return \str_replace(['/', '\\'], \DIRECTORY_SEPARATOR, \ltrim($rel, '/\\'));
    }
}

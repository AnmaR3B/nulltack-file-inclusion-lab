<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/**
 * The canonicalise-then-compare pattern the platform uses for its OWN file
 * access (module content). This is the secure reference Lab 08 teaches:
 * resolve to an absolute real path, reject on failure, and confirm it stays
 * under the allowed base with a separator-aware prefix check.
 *
 * This is NOT used for the vulnerable lab targets — those are deliberately
 * insecure (see DESIGN.md s0).
 */
final class SafePath
{
    /** Resolve $candidate and return it only if it is really inside $baseDir; else null. */
    public static function within(string $baseDir, string $candidate): ?string
    {
        $base = \realpath($baseDir);
        $real = \realpath($candidate);
        if ($base === false || $real === false) {
            return null;                         // missing file / dir => reject (correct check, cf. C9)
        }
        $baseWithSep = \rtrim($base, '/\\') . \DIRECTORY_SEPARATOR;
        if ($real === $base) {
            return $real;
        }
        // On Windows the filesystem is case-insensitive; compare accordingly.
        $needle = $baseWithSep;
        $hay    = $real;
        if (\DIRECTORY_SEPARATOR === '\\') {
            $needle = \strtolower($needle);
            $hay    = \strtolower($hay);
        }
        return \str_starts_with($hay, $needle) ? $real : null;
    }

    /** True when $id is a safe two-digit module id (defence in depth over the allowlist). */
    public static function isModuleId(string $id): bool
    {
        return (bool) \preg_match('/^0[1-8]$/', $id);
    }
}

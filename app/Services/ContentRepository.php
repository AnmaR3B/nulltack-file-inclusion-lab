<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Support\{Paths, SafePath};

/**
 * Reads module content section files for allowlisted module IDs only.
 * Section names are from a fixed set, never from request data. Every resolved
 * path is checked to stay under modules/ (SR-03, the Lab 08 pattern applied to
 * the platform itself).
 */
final class ContentRepository
{
    private const SECTIONS = [
        'introduction' => '01-introduction.md',
        'theory'       => '02-theory.md',
        'demo'         => '03-demo.md',
        'implications' => '08-implications.md',
        'mitigation'   => '09-mitigation.md',
    ];

    public function section(string $moduleId, string $section): ?string
    {
        if (!SafePath::isModuleId($moduleId) || !isset(self::SECTIONS[$section])) {
            return null;
        }
        $file = Paths::modules("lab{$moduleId}/content/en/" . self::SECTIONS[$section]);
        $real = SafePath::within(Paths::modules(), $file);
        if ($real === null || !\is_file($real)) {
            return null;
        }
        return (string) \file_get_contents($real);
    }
}

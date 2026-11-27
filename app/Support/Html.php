<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

/** Output-encoding helpers. Views call e()/attr() on EVERY dynamic value (SR-08). */
final class Html
{
    public static function e(string|int|float|null $v): string
    {
        return \htmlspecialchars((string) $v, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function attr(string|int|float|null $v): string
    {
        return self::e($v);
    }
}

namespace NullTack\Lab; // convenience globals in the root namespace for templates

if (!\function_exists('NullTack\\Lab\\e')) {
    function e(string|int|float|null $v): string { return \NullTack\Lab\Support\Html::e($v); }
    function attr(string|int|float|null $v): string { return \NullTack\Lab\Support\Html::attr($v); }
}

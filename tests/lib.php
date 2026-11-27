<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
// Minimal zero-dependency test harness (no Composer required, works offline).
declare(strict_types=1);

final class T
{
    public static int $pass = 0;
    public static int $fail = 0;
    /** @var array<int,array{id:string,desc:string,ok:bool,detail:string}> */
    public static array $rows = [];

    public static function check(string $id, string $desc, bool $ok, string $detail = ''): void
    {
        self::$rows[] = ['id' => $id, 'desc' => $desc, 'ok' => $ok, 'detail' => $detail];
        $ok ? self::$pass++ : self::$fail++;
        \printf("  [%s] %-6s %s%s\n", $ok ? 'PASS' : 'FAIL', $id, $desc,
            $ok ? '' : "  <-- {$detail}");
    }

    public static function eq(string $id, string $desc, mixed $want, mixed $got): void
    {
        self::check($id, $desc, $want === $got, 'want=' . \var_export($want, true) . ' got=' . \var_export($got, true));
    }

    public static function summary(): int
    {
        \printf("\n%d passed, %d failed, %d total\n", self::$pass, self::$fail, self::$pass + self::$fail);
        return self::$fail === 0 ? 0 : 1;
    }
}

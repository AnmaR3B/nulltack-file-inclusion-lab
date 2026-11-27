<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

return [
    'driver' => 'sqlite',
    'path'   => \NullTack\Lab\Support\Paths::storage('database/lab.sqlite'),
    'pragmas'=> [
        'journal_mode' => 'WAL',
        'foreign_keys' => 'ON',
        'busy_timeout' => '3000',
    ],
];

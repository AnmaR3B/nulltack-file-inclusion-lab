<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

return [
    'name'        => 'NullTack File Inclusion Lab',
    'tagline'     => 'Hack to Learn. Learn to Defend.',
    'version'     => '0.4.0',
    'year'        => 2026,
    // debug shows the config-doctor banner and verbose errors; OFF for release
    'debug'       => (getenv('NT_DEBUG') === '1'),
    'base_path'   => '/nulltack-file-inclusion-lab/public',
    'default_profile' => 'student',

    'hint_penalty'   => [10, 20, 30],   // percent, per hint level
    'score_floor_pct'=> 10,             // min % of points once solved
    'max_input_bytes'=> 512,

    'session' => [
        'name'      => 'NTLAB_SID',
        'save_path' => \NullTack\Lab\Support\Paths::storage('sessions'),
        'lifetime'  => 0,
        'cookie'    => ['httponly' => true, 'samesite' => 'Strict', 'secure' => false],
    ],

    // assessment unlocks after these modules are complete
    'assessment_unlock_after' => ['01', '02', '03', '04', '05', '06'],
];

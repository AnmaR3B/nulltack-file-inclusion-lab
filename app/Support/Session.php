<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Support;

use NullTack\Lab\Repositories\ProfileRepository;

/** Current learning profile, backed by the session + profiles table. */
final class Session
{
    private ?array $profile = null;

    public function __construct(private ProfileRepository $profiles, private string $default) {}

    public function profile(): array
    {
        if ($this->profile !== null) {
            return $this->profile;
        }
        $id = $_SESSION['profile_id'] ?? null;
        $p = \is_int($id) ? $this->profiles->byId($id) : null;
        if ($p === null) {
            $p = $this->profiles->ensure($this->default);
            $_SESSION['profile_id'] = (int) $p['id'];
        }
        return $this->profile = $p;
    }
}

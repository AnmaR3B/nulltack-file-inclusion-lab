<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Middleware;

use NullTack\Lab\Http\{Request, Response};

/** Starts a hardened session (SR-14). */
final class StartSession
{
    /** @param array<string,mixed> $cfg */
    public function __construct(private array $cfg) {}

    public function __invoke(Request $request, callable $next): Response
    {
        if (\session_status() !== \PHP_SESSION_ACTIVE) {
            $path = $this->cfg['save_path'];
            if (!\is_dir($path)) {
                @\mkdir($path, 0700, true);
            }
            \session_name($this->cfg['name']);
            \session_save_path($path);
            \ini_set('session.use_strict_mode', '1');
            \ini_set('session.use_only_cookies', '1');
            \session_set_cookie_params([
                'lifetime' => $this->cfg['lifetime'],
                'path'     => '/',
                'httponly' => $this->cfg['cookie']['httponly'],
                'samesite' => $this->cfg['cookie']['samesite'],
                'secure'   => $this->cfg['cookie']['secure'],
            ]);
            @\session_start();
        }
        return $next($request);
    }
}

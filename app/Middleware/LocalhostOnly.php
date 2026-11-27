<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Middleware;

use NullTack\Lab\Http\{Request, Response};

/** Rejects any request whose client is not loopback (SR-04 / T7). */
final class LocalhostOnly
{
    private const LOOPBACK = ['127.0.0.1', '::1', '0:0:0:0:0:0:0:1'];

    public function __invoke(Request $request, callable $next): Response
    {
        $addr = $request->remoteAddr();
        if ($addr !== '' && !\in_array($addr, self::LOOPBACK, true)) {
            return Response::html(
                '<h1>403 — localhost only</h1><p>This training lab only serves 127.0.0.1. '
                . 'Do not expose it to a network.</p>', 403
            );
        }
        return $next($request);
    }
}

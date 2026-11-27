<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Middleware;

use NullTack\Lab\Http\{Request, Response};

/** Adds CSP and hardening headers to every response (SR-09). */
final class SecurityHeaders
{
    public function __invoke(Request $request, callable $next): Response
    {
        $res = $next($request);
        $csp = "default-src 'self'; script-src 'self'; style-src 'self'; "
             . "img-src 'self' data:; font-src 'self'; connect-src 'self'; "
             . "base-uri 'none'; form-action 'self'; frame-ancestors 'none'";
        $res->headers += [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options'  => 'nosniff',
            'X-Frame-Options'         => 'DENY',
            'Referrer-Policy'         => 'no-referrer',
        ];
        if ($request->isPost()) {
            $res->headers['Cache-Control'] = 'no-store';
        }
        return $res;
    }
}

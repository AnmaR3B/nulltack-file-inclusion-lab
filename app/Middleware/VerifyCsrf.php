<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Middleware;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Support\Csrf;

/** Rejects any POST without a valid CSRF token (SR-07). GET never changes state. */
final class VerifyCsrf
{
    public function __invoke(Request $request, callable $next): Response
    {
        if ($request->isPost() && !Csrf::check($request->string('_csrf'))) {
            return Response::html('<h1>403 — invalid or missing CSRF token</h1>', 403);
        }
        return $next($request);
    }
}

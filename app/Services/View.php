<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Http\{Request, Response};
use NullTack\Lab\Support\Paths;

/** Renders fixed PHP templates in app/Views. Templates escape every value. */
final class View
{
    /** @param array<string,mixed> $globals */
    public function __construct(private array $globals = []) {}

    /** @param array<string,mixed> $data */
    public function render(string $template, array $data = []): string
    {
        $file = Paths::root('app/Views/' . \str_replace(['..', '\\'], '', $template) . '.php');
        if (!\is_file($file)) {
            throw new \RuntimeException("View not found: {$template}");
        }
        \extract($this->globals, \EXTR_SKIP);
        \extract($data, \EXTR_SKIP);
        \ob_start();
        require $file;
        return (string) \ob_get_clean();
    }

    /** @param array<string,mixed> $data */
    public function page(string $template, array $data = []): Response
    {
        $data['_body'] = $this->render($template, $data);
        return Response::html($this->render('layout', $data));
    }

    public function error(int $status, string $message, ?Request $request = null, string $detail = ''): Response
    {
        if ($request !== null && $request->wantsJson()) {
            return Response::json(['error' => $message], $status);
        }
        $body = $this->render('pages/error', ['status' => $status, 'message' => $message, 'detail' => $detail]);
        return Response::html($this->render('layout', ['title' => (string) $status, '_body' => $body, 'bare' => true]), $status);
    }
}

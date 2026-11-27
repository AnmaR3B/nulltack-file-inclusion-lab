<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Http;

use function NullTack\Lab\base;

final class Response
{
    /** @param array<string,string> $headers */
    public function __construct(
        public string $body = '',
        public int $status = 200,
        public array $headers = [],
    ) {}

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $json = \json_encode($data, \JSON_THROW_ON_ERROR | \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_UNESCAPED_SLASHES);
        return new self($json, $status, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public static function redirect(string $to, int $status = 303): self
    {
        // Prepend base path to relative redirects
        if (\str_starts_with($to, '/')) {
            $to = base($to);
        }
        return new self('', $status, ['Location' => $to]);
    }

    public function withHeader(string $k, string $v): self
    {
        $this->headers[$k] = $v;
        return $this;
    }

    public function send(): void
    {
        \http_response_code($this->status);
        foreach ($this->headers as $k => $v) {
            \header($k . ': ' . $v);
        }
        echo $this->body;
    }
}

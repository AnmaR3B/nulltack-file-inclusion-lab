<?php
// © 2026 NullTack — nulltack.com
// For authorised use only. See LICENSE.
declare(strict_types=1);

namespace NullTack\Lab\Services;

use NullTack\Lab\Support\Html;

/**
 * A small, safe, line-based Markdown subset. It ESCAPES first, then formats,
 * so authored content can never inject HTML. No external library (ADR-005).
 * Supports: # ## ###, paragraphs, - / 1. lists, fenced ``` code, > quote,
 * inline **bold** *italic* `code` [text](url), tables, and :::callout blocks.
 * Linear time — no catastrophic backtracking (T8).
 */
final class MarkdownRenderer
{
    public function render(string $md): string
    {
        $lines = \preg_split('/\r\n|\r|\n/', $md) ?: [];
        $html = [];
        $i = 0; $n = \count($lines);

        while ($i < $n) {
            $line = $lines[$i];

            // fenced code
            if (\preg_match('/^```(\w*)\s*$/', $line, $m)) {
                $buf = [];
                $i++;
                while ($i < $n && !\preg_match('/^```\s*$/', $lines[$i])) {
                    $buf[] = Html::e($lines[$i]); $i++;
                }
                $i++; // closing fence
                $html[] = '<pre class="nt-code"><code>' . \implode("\n", $buf) . '</code></pre>';
                continue;
            }

            // callout :::type ... :::
            if (\preg_match('/^:::(then-vs-now|note|warning)\s*$/', $line, $m)) {
                $buf = []; $i++;
                while ($i < $n && \trim($lines[$i]) !== ':::') {
                    $buf[] = $lines[$i]; $i++;
                }
                $i++;
                $cls = ['then-vs-now' => 'co-then', 'note' => 'co-note', 'warning' => 'co-warn'][$m[1]];
                $label = ['then-vs-now' => 'Then vs now', 'note' => 'Note', 'warning' => 'Warning'][$m[1]];
                $html[] = '<div class="nt-callout ' . $cls . '"><b>' . $label . ':</b> '
                        . $this->inline(\implode(' ', $buf)) . '</div>';
                continue;
            }

            // heading
            if (\preg_match('/^(#{1,3})\s+(.*)$/', $line, $m)) {
                $lvl = \strlen($m[1]) + 1; // #->h2 so it sits under the page h1
                $html[] = "<h{$lvl}>" . $this->inline($m[2]) . "</h{$lvl}>";
                $i++; continue;
            }

            // blockquote
            if (\preg_match('/^>\s?(.*)$/', $line, $m)) {
                $buf = [];
                while ($i < $n && \preg_match('/^>\s?(.*)$/', $lines[$i], $mm)) {
                    $buf[] = $mm[1]; $i++;
                }
                $html[] = '<blockquote>' . $this->inline(\implode(' ', $buf)) . '</blockquote>';
                continue;
            }

            // table (header | --- | rows)
            if (\str_contains($line, '|') && isset($lines[$i + 1]) && \preg_match('/^\s*\|?[\s:|-]+\|?\s*$/', $lines[$i + 1])) {
                $rows = [];
                while ($i < $n && \str_contains($lines[$i], '|')) {
                    $rows[] = $lines[$i]; $i++;
                }
                $html[] = $this->table($rows);
                continue;
            }

            // unordered / ordered list
            if (\preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $line)) {
                $ordered = (bool) \preg_match('/^\s*\d+\.\s/', $line);
                $items = [];
                while ($i < $n && \preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $lines[$i], $mm)) {
                    $items[] = '<li>' . $this->inline($mm[3]) . '</li>'; $i++;
                }
                $tag = $ordered ? 'ol' : 'ul';
                $html[] = "<{$tag} class=\"nt-obj\">" . \implode('', $items) . "</{$tag}>";
                continue;
            }

            // blank
            if (\trim($line) === '') { $i++; continue; }

            // paragraph (gather until blank)
            $buf = [];
            while ($i < $n && \trim($lines[$i]) !== '' && !\preg_match('/^(#{1,3}\s|```|>|:::|\s*([-*]|\d+\.)\s)/', $lines[$i])) {
                $buf[] = $lines[$i]; $i++;
            }
            $html[] = '<p>' . $this->inline(\implode(' ', $buf)) . '</p>';
        }

        return \implode("\n", $html);
    }

    private function table(array $rows): string
    {
        $cells = static fn(string $r): array => \array_map('trim', \explode('|', \trim($r, " \t|")));
        $head = $cells(\array_shift($rows));
        \array_shift($rows); // divider
        $out = '<table class="nt-table"><thead><tr>';
        foreach ($head as $h) { $out .= '<th>' . $this->inline($h) . '</th>'; }
        $out .= '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $out .= '<tr>';
            foreach ($cells($r) as $c) { $out .= '<td>' . $this->inline($c) . '</td>'; }
            $out .= '</tr>';
        }
        return $out . '</tbody></table>';
    }

    /** Inline formatting. Input is escaped FIRST; only our own tags are introduced. */
    private function inline(string $text): string
    {
        $t = Html::e($text);
        // links [label](http(s)|relative)
        $t = \preg_replace_callback('/\[([^\]]{1,120})\]\(((?:https?:\/\/|\/|\.\/)[^)\s]{1,300})\)/', static function ($m) {
            // $m already escaped; href is safe subset
            return '<a href="' . $m[2] . '" rel="noopener">' . $m[1] . '</a>';
        }, $t) ?? $t;
        $t = \preg_replace('/`([^`]{1,200})`/', '<code>$1</code>', $t) ?? $t;
        $t = \preg_replace('/\*\*([^*]{1,200})\*\*/', '<strong>$1</strong>', $t) ?? $t;
        $t = \preg_replace('/(?<!\*)\*([^*]{1,200})\*(?!\*)/', '<em>$1</em>', $t) ?? $t;
        return $t;
    }
}

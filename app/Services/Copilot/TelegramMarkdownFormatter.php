<?php

namespace App\Services\Copilot;

class TelegramMarkdownFormatter
{
    public const DEFAULT_MAX_CHUNK_LENGTH = 3800;

    /**
     * Ubah Markdown menjadi daftar potongan pesan siap kirim ke Telegram (parse_mode: HTML)
     * beserta fallback plain text untuk setiap potongan.
     *
     * @return array<int, array{html: string, plain: string}>
     */
    public function formatToHtmlChunks(string $markdown, int $maxChunkLen = self::DEFAULT_MAX_CHUNK_LENGTH): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($normalized === '') {
            return [];
        }

        $maxChunkLen = max(100, $maxChunkLen);
        $prepared = $this->convertTablesToLists($normalized);
        $rawChunks = $this->splitMarkdownSafely($prepared, $maxChunkLen);

        $result = [];
        foreach ($rawChunks as $mdChunk) {
            $html = $this->toTelegramHtml($mdChunk);
            $plain = $this->toPlainTextFallback($mdChunk);

            if (trim($html) === '' && trim($plain) === '') {
                continue;
            }

            $result[] = [
                'html'  => $html,
                'plain' => $plain,
            ];
        }

        return $result;
    }

    /**
     * Konversi satu blok Markdown menjadi Telegram HTML yang aman (<b>, <i>, <code>, <pre>).
     */
    public function toTelegramHtml(string $block): string
    {
        $text = str_replace(["\r\n", "\r", "\x02", "\x03"], ["\n", "\n", '', ''], $block);
        if (trim($text) === '') {
            return '';
        }

        $placeholders = [];
        $phIndex = 0;

        // 1. Ekstrak fenced code block (```...```) terlebih dahulu
        $text = preg_replace_callback(
            '/```(?:[^\n`]*)\n([\s\S]*?)```|```([^`\n]+)```/u',
            static function (array $m) use (&$placeholders, &$phIndex): string {
                $code = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
                $escaped = htmlspecialchars(rtrim($code, "\n"), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $token = "\x02TGPRE" . $phIndex . "\x03";
                $placeholders[$token] = '<pre>' . $escaped . '</pre>';
                $phIndex++;

                return $token;
            },
            $text
        ) ?? $text;

        // 2. Ekstrak inline code (`...`)
        $text = preg_replace_callback(
            '/(?<!`)`([^`\n]+?)`(?!`)/u',
            static function (array $m) use (&$placeholders, &$phIndex): string {
                $escaped = htmlspecialchars($m[1], ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $token = "\x02TGCODE" . $phIndex . "\x03";
                $placeholders[$token] = '<code>' . $escaped . '</code>';
                $phIndex++;

                return $token;
            },
            $text
        ) ?? $text;

        // 3. Escape seluruh karakter HTML (<, >, &) pada teks normal
        $text = htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // 4. Normalisasi bullet line SEBELUM memproses tanda bintang bold/italic
        $text = preg_replace('/^([ \t]*)[-*•][ \t]+(.+)$/mu', '$1• $2', $text) ?? $text;

        // 5. Konversi heading (#..######) -> <b>...</b> (hindari nested <b> bila ada **)
        $text = preg_replace_callback(
            '/^#{1,6}[ \t]+(.+)$/mu',
            static function (array $m): string {
                $inner = preg_replace('/\*\*([^\s*\n](?:[^*\n]*?[^\s*\n])?)\*\*/u', '$1', $m[1]) ?? $m[1];
                $inner = preg_replace('/(?<!\*)\*([^\s*\n][^*\n]*?[^\s*\n]|[^\s*\n])\*(?!\*)/u', '$1', $inner) ?? $inner;

                return '<b>' . trim($inner) . '</b>';
            },
            $text
        ) ?? $text;

        // 6. Konversi blockquote (&gt; ...)
        $text = preg_replace('/^&gt;[ \t]?(.*)$/mu', '│ <i>$1</i>', $text) ?? $text;

        // 7. Konversi inline formatting: ***bold-italic***, **bold**, *bold*, _italic_
        $text = preg_replace('/\*\*\*([^\s*\n](?:[^*\n]*?[^\s*\n])?)\*\*\*/u', '<b><i>$1</i></b>', $text) ?? $text;
        $text = preg_replace('/\*\*([^\s*\n](?:[^*\n]*?[^\s*\n])?)\*\*/u', '<b>$1</b>', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*([^\s*\n][^*\n]*?[^\s*\n]|[^\s*\n])\*(?!\*)/u', '<b>$1</b>', $text) ?? $text;
        $text = preg_replace('/(?<![\w])_([^\s_\n](?:[^_\n]*?[^\s_\n])?)_(?![\w])/u', '<i>$1</i>', $text) ?? $text;

        // 8. Kembalikan placeholder <pre> & <code>
        if ($placeholders !== []) {
            $text = strtr($text, $placeholders);
        }

        return $text;
    }

    /**
     * Bersihkan sintaks Markdown menjadi teks polos yang rapi untuk fallback bila Telegram menolak HTML.
     */
    public function toPlainTextFallback(string $markdown): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($markdown));
        if ($text === '') {
            return '';
        }

        $text = $this->convertTablesToLists($text);

        // Buka fenced code block & inline code
        $text = preg_replace('/```(?:[^\n`]*)\n([\s\S]*?)```/u', '$1', $text) ?? $text;
        $text = preg_replace('/```([^`\n]+)```/u', '$1', $text) ?? $text;
        $text = preg_replace('/(?<!`)`([^`\n]+?)`(?!`)/u', '$1', $text) ?? $text;

        // Normalisasi bullet & heading & blockquote
        $text = preg_replace('/^([ \t]*)[-*•][ \t]+(.+)$/mu', '$1• $2', $text) ?? $text;
        $text = preg_replace('/^#{1,6}[ \t]+(.+)$/mu', '$1', $text) ?? $text;
        $text = preg_replace('/^>[ \t]?(.*)$/mu', '│ $1', $text) ?? $text;

        // Hapus penanda bold/italic dengan tetap menjaga underscore pada identifier
        $text = preg_replace('/\*\*\*([^\s*\n](?:[^*\n]*?[^\s*\n])?)\*\*\*/u', '$1', $text) ?? $text;
        $text = preg_replace('/\*\*([^\s*\n](?:[^*\n]*?[^\s*\n])?)\*\*/u', '$1', $text) ?? $text;
        $text = preg_replace('/(?<!\*)\*([^\s*\n][^*\n]*?[^\s*\n]|[^\s*\n])\*(?!\*)/u', '$1', $text) ?? $text;
        $text = preg_replace('/(?<![\w])_([^\s_\n](?:[^_\n]*?[^\s_\n])?)_(?![\w])/u', '$1', $text) ?? $text;

        return trim($text);
    }

    /**
     * Ubah blok tabel Markdown berpipa menjadi daftar poin/kartu ringkas yang ramah layar HP.
     */
    public function convertTablesToLists(string $markdown): string
    {
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $markdown));
        $total = count($lines);
        $output = [];
        $inFence = false;
        $i = 0;

        while ($i < $total) {
            $line = $lines[$i];

            if (preg_match('/^\s*```/', $line) === 1) {
                $inFence = ! $inFence;
                $output[] = $line;
                $i++;
                continue;
            }

            if (
                ! $inFence
                && ($i + 1) < $total
                && str_contains($line, '|')
                && $this->isSeparatorRow($lines[$i + 1])
            ) {
                $headers = $this->parseTableRow($line);
                $sepCells = $this->parseTableRow($lines[$i + 1]);

                if (count($headers) >= 1 && count($sepCells) >= 1) {
                    $rows = [];
                    $j = $i + 2;
                    while ($j < $total && trim($lines[$j]) !== '' && str_contains($lines[$j], '|')) {
                        if (preg_match('/^\s*```/', $lines[$j]) === 1) {
                            break;
                        }
                        $rows[] = $this->parseTableRow($lines[$j]);
                        $j++;
                    }

                    if ($rows !== []) {
                        foreach ($this->renderTableRowsAsList($headers, $rows) as $listLine) {
                            $output[] = $listLine;
                        }
                        $i = $j;
                        continue;
                    }
                }
            }

            $output[] = $line;
            $i++;
        }

        return implode("\n", $output);
    }

    /**
     * @param string[] $headers
     * @param array<int, string[]> $rows
     * @return string[]
     */
    private function renderTableRowsAsList(array $headers, array $rows): array
    {
        $colCount = count($headers);
        $cleanHeaders = array_map(fn (string $h): string => $this->stripOuterStars($h), $headers);
        $rendered = [];

        foreach ($rows as $rowIndex => $cells) {
            if ($colCount === 1) {
                $val0 = trim((string) ($cells[0] ?? ''));
                if ($val0 !== '') {
                    $rendered[] = '• ' . $val0;
                }
                continue;
            }

            if ($colCount === 2) {
                $v0 = $this->stripOuterStars((string) ($cells[0] ?? ''));
                $h1 = $cleanHeaders[1] !== '' ? $cleanHeaders[1] : 'Keterangan';
                $v1 = trim((string) ($cells[1] ?? ''));

                if ($v0 !== '') {
                    $rendered[] = "• **{$v0}** — {$h1}: " . ($v1 !== '' ? $v1 : '-');
                } else {
                    $rendered[] = "• {$h1}: " . ($v1 !== '' ? $v1 : '-');
                }
                continue;
            }

            $num = $rowIndex + 1;
            $v0 = $this->stripOuterStars((string) ($cells[0] ?? ''));
            $title = $v0 !== '' ? "**{$v0}**" : '**Item ' . $num . '**';

            $details = [];
            for ($c = 1; $c < $colCount; $c++) {
                $label = $cleanHeaders[$c] !== '' ? $cleanHeaders[$c] : 'Kolom ' . ($c + 1);
                $val = trim((string) ($cells[$c] ?? ''));
                $details[] = $label . ': ' . ($val !== '' ? $val : '-');
            }

            $rendered[] = "{$num}. {$title}\n   " . implode(' | ', $details);
        }

        return $rendered;
    }

    private function isSeparatorRow(string $line): bool
    {
        $trimmed = trim($line);
        if ($trimmed === '' || (! str_contains($trimmed, '-') && ! str_contains($trimmed, '|'))) {
            return false;
        }
        if (! str_contains($trimmed, '|')) {
            return false;
        }

        $cells = $this->parseTableRow($trimmed);
        if ($cells === []) {
            return false;
        }

        foreach ($cells as $cell) {
            if (preg_match('/^:?-{2,}:?$/', $cell) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return string[]
     */
    private function parseTableRow(string $line): array
    {
        $trimmed = trim($line);
        if (str_starts_with($trimmed, '|')) {
            $trimmed = substr($trimmed, 1);
        }
        if (str_ends_with($trimmed, '|')) {
            $trimmed = substr($trimmed, 0, -1);
        }

        $cells = preg_split('/(?<!\\\\)\|/', $trimmed);
        if (! is_array($cells)) {
            return [];
        }

        return array_map(
            static fn (string $cell): string => trim(str_replace('\|', '|', $cell)),
            $cells
        );
    }

    private function stripOuterStars(string $value): string
    {
        $trimmed = trim($value);
        if (preg_match('/^\*\*(.+)\*\*$/s', $trimmed, $m) === 1) {
            return trim($m[1]);
        }
        if (preg_match('/^\*([^\*\n]+)\*$/s', $trimmed, $m) === 1) {
            return trim($m[1]);
        }

        return $trimmed;
    }

    /**
     * Pecah Markdown menjadi segmen-segmen yang tidak memotong blok kode ataupun tag HTML hasil konversi,
     * dan memastikan panjang HTML tiap chunk <= $maxChunkLen.
     *
     * @return string[]
     */
    private function splitMarkdownSafely(string $markdown, int $maxChunkLen): array
    {
        if (mb_strlen($this->toTelegramHtml($markdown), 'UTF-8') <= $maxChunkLen) {
            return [$markdown];
        }

        $segments = $this->splitIntoTopLevelSegments($markdown);
        $chunks = [];
        $current = '';

        foreach ($segments as $segment) {
            $candidate = $current === '' ? $segment : ($current . "\n\n" . $segment);
            if (mb_strlen($this->toTelegramHtml($candidate), 'UTF-8') <= $maxChunkLen) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
                $current = '';
            }

            if (mb_strlen($this->toTelegramHtml($segment), 'UTF-8') <= $maxChunkLen) {
                $current = $segment;
                continue;
            }

            foreach ($this->splitOversizedSegment($segment, $maxChunkLen) as $subPiece) {
                $chunks[] = $subPiece;
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * Pisahkan dokumen menjadi blok paragraf & blok fenced code utuh.
     *
     * @return string[]
     */
    private function splitIntoTopLevelSegments(string $markdown): array
    {
        $lines = explode("\n", $markdown);
        $segments = [];
        $buffer = [];
        $inFence = false;

        foreach ($lines as $line) {
            if (preg_match('/^\s*```/', $line) === 1) {
                if (! $inFence) {
                    if ($buffer !== []) {
                        $text = trim(implode("\n", $buffer));
                        if ($text !== '') {
                            $segments[] = $text;
                        }
                        $buffer = [];
                    }
                    $inFence = true;
                    $buffer[] = $line;
                } else {
                    $buffer[] = $line;
                    $segments[] = implode("\n", $buffer);
                    $buffer = [];
                    $inFence = false;
                }
                continue;
            }

            if ($inFence) {
                $buffer[] = $line;
                continue;
            }

            if (trim($line) === '') {
                if ($buffer !== []) {
                    $text = trim(implode("\n", $buffer));
                    if ($text !== '') {
                        $segments[] = $text;
                    }
                    $buffer = [];
                }
                continue;
            }

            $buffer[] = $line;
        }

        if ($buffer !== []) {
            $text = trim(implode("\n", $buffer));
            if ($text !== '') {
                if ($inFence) {
                    $text .= "\n```";
                }
                $segments[] = $text;
            }
        }

        return $segments;
    }

    /**
     * @return string[]
     */
    private function splitOversizedSegment(string $segment, int $maxChunkLen): array
    {
        // Fenced code block yang melebihi batas: pecah per baris sambil menutup & membuka ``` di setiap potongan
        if (preg_match('/^```([^\n`]*)\n([\s\S]*?)\n?```$/u', $segment, $m) === 1) {
            $lang = $m[1];
            $innerLines = explode("\n", $m[2]);
            $pieces = [];
            $acc = [];

            foreach ($innerLines as $codeLine) {
                $candidateLines = array_merge($acc, [$codeLine]);
                $candidateBlock = "```{$lang}\n" . implode("\n", $candidateLines) . "\n```";

                if ($acc !== [] && mb_strlen($this->toTelegramHtml($candidateBlock), 'UTF-8') > $maxChunkLen) {
                    $pieces[] = "```{$lang}\n" . implode("\n", $acc) . "\n```";
                    $acc = [$codeLine];
                } else {
                    $acc = $candidateLines;
                }
            }

            if ($acc !== []) {
                $lastBlock = "```{$lang}\n" . implode("\n", $acc) . "\n```";
                if (mb_strlen($this->toTelegramHtml($lastBlock), 'UTF-8') <= $maxChunkLen) {
                    $pieces[] = $lastBlock;
                } else {
                    foreach ($this->splitPlainLinesByLength(implode("\n", $acc), $maxChunkLen) as $rawPart) {
                        $pieces[] = "```{$lang}\n{$rawPart}\n```";
                    }
                }
            }

            return $pieces;
        }

        // Segmen teks biasa: pecah per baris terlebih dahulu
        $lines = explode("\n", $segment);
        $pieces = [];
        $current = '';

        foreach ($lines as $line) {
            $candidate = $current === '' ? $line : ($current . "\n" . $line);
            if (mb_strlen($this->toTelegramHtml($candidate), 'UTF-8') <= $maxChunkLen) {
                $current = $candidate;
                continue;
            }

            if ($current !== '') {
                $pieces[] = $current;
                $current = '';
            }

            if (mb_strlen($this->toTelegramHtml($line), 'UTF-8') <= $maxChunkLen) {
                $current = $line;
                continue;
            }

            foreach ($this->splitPlainLinesByLength($line, $maxChunkLen) as $subLine) {
                $pieces[] = $subLine;
            }
        }

        if ($current !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }

    /**
     * Pecah satu baris panjang berdasarkan spasi / batas karakter dengan memastikan HTML <= $maxChunkLen.
     *
     * @return string[]
     */
    private function splitPlainLinesByLength(string $line, int $maxChunkLen): array
    {
        $remaining = trim($line);
        if ($remaining === '') {
            return [];
        }

        $parts = [];
        while ($remaining !== '') {
            if (mb_strlen($this->toTelegramHtml($remaining), 'UTF-8') <= $maxChunkLen) {
                $parts[] = $remaining;
                break;
            }

            $limit = min(mb_strlen($remaining, 'UTF-8'), $maxChunkLen);
            while ($limit > 1) {
                $slice = mb_substr($remaining, 0, $limit, 'UTF-8');
                $spacePos = mb_strrpos($slice, ' ', 0, 'UTF-8');
                if ($spacePos !== false && $spacePos >= (int) ($limit * 0.5)) {
                    $candidate = rtrim(mb_substr($remaining, 0, $spacePos, 'UTF-8'));
                    $nextLen = $spacePos;
                } else {
                    $candidate = $slice;
                    $nextLen = $limit;
                }

                if ($candidate !== '' && mb_strlen($this->toTelegramHtml($candidate), 'UTF-8') <= $maxChunkLen) {
                    $parts[] = $candidate;
                    $remaining = ltrim(mb_substr($remaining, $nextLen, null, 'UTF-8'));
                    continue 2;
                }

                $limit = max(1, (int) floor($limit * 0.75));
            }

            $char = mb_substr($remaining, 0, 1, 'UTF-8');
            $parts[] = $char;
            $remaining = ltrim(mb_substr($remaining, 1, null, 'UTF-8'));
        }

        return $parts;
    }
}

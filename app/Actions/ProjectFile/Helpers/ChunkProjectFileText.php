<?php

namespace App\Actions\ProjectFile\Helpers;

class ChunkProjectFileText
{
    /**
     * Split a file's text into parts of about `$size` characters, on paragraph boundaries, and a
     * Markdown heading always starts a new part. Each part keeps the heading it is under. A
     * paragraph longer than a part is cut on whitespace.
     *
     * @return list<array{heading: string|null, content: string}>
     */
    public function handle(string $text, int $size): array
    {
        $blocks = preg_split('/\n\s*\n/', str_replace(["\r\n", "\r"], "\n", $text)) ?: [];
        $chunks = [];
        $heading = null;
        $current = '';

        $flush = function () use (&$chunks, &$current, &$heading): void {
            if (trim($current) !== '') {
                $chunks[] = ['heading' => $heading, 'content' => trim($current)];
            }

            $current = '';
        };

        foreach ($blocks as $block) {
            $block = trim($block);

            if ($block === '') {
                continue;
            }

            if (preg_match('/^#{1,6}\s+(.+)$/m', strtok($block, "\n") ?: '', $match) === 1) {
                $flush();
                $heading = mb_substr(trim($match[1], " #\t"), 0, 255);
            }

            foreach ($this->pieces($block, $size) as $piece) {
                if ($current !== '' && mb_strlen($current) + mb_strlen($piece) + 2 > $size) {
                    $flush();
                }

                $current .= ($current === '' ? '' : "\n\n").$piece;
            }
        }

        $flush();

        return $chunks;
    }

    /**
     * A block cut into pieces no longer than `$size`: on its lines first, and a line longer than
     * that on whitespace where it can.
     *
     * @return list<string>
     */
    private function pieces(string $block, int $size): array
    {
        if (mb_strlen($block) <= $size) {
            return [$block];
        }

        $pieces = [];
        $current = '';
        $currentLength = 0;

        foreach (explode("\n", $block) as $line) {
            foreach ($this->cut($line, $size) as $part) {
                $partLength = mb_strlen($part);

                if ($current !== '' && $currentLength + 1 + $partLength > $size) {
                    $pieces[] = $current;
                    $current = '';
                    $currentLength = 0;
                }

                $current .= ($current === '' ? '' : "\n").$part;
                $currentLength += ($currentLength === 0 ? 0 : 1) + $partLength;
            }
        }

        if (trim($current) !== '') {
            $pieces[] = $current;
        }

        return $pieces;
    }

    /**
     * A line cut into parts no longer than `$size`, on the last space in each part where there is
     * one. The line is measured once, and each part read from its offset.
     *
     * @return list<string>
     */
    private function cut(string $line, int $size): array
    {
        $length = mb_strlen($line);

        if ($length <= $size) {
            return trim($line) === '' ? [] : [$line];
        }

        $parts = [];

        for ($offset = 0; $offset < $length; $offset += $take) {
            $window = mb_substr($line, $offset, $size);
            $space = $offset + $size < $length ? mb_strrpos($window, ' ') : false;
            $take = $space === false || $space === 0 ? mb_strlen($window) : $space + 1;
            $part = trim(mb_substr($window, 0, $take));

            if ($part !== '') {
                $parts[] = $part;
            }
        }

        return $parts;
    }
}

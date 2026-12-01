<?php

namespace App\Actions\ProjectFile\Readers;

/**
 * The text one read of an Office file collects, as Markdown blocks, within a budget of bytes:
 * a block that doesn't fit is cut, and nothing more is added once it is spent. It also counts
 * the XML read from the file, for `ReadOfficeFile`'s limits.
 */
final class OfficeText
{
    /** @var list<string> */
    private array $blocks = [];

    private int $length = 0;

    public int $xmlBytesRead = 0;

    public function __construct(
        public readonly int $maxBytes,
    ) {}

    public function add(string $block): void
    {
        if (trim($block) === '' || $this->isFull()) {
            return;
        }

        $block = mb_strcut($block, 0, $this->remaining(), 'UTF-8');
        $this->blocks[] = $block;
        $this->length += strlen($block) + 2;
    }

    /**
     * How many more bytes of text fit.
     */
    public function remaining(): int
    {
        return max(0, $this->maxBytes - $this->length);
    }

    public function isFull(): bool
    {
        return $this->remaining() === 0;
    }

    public function text(): string
    {
        return mb_strcut(trim(implode("\n\n", $this->blocks)), 0, $this->maxBytes, 'UTF-8');
    }
}

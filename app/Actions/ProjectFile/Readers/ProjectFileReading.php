<?php

namespace App\Actions\ProjectFile\Readers;

/**
 * What a reader got from a file: its text, or why it has none. A reader may also have written
 * the file's summary as it read it (`ReadFileWithAi`).
 */
final readonly class ProjectFileReading
{
    public function __construct(
        public ?string $text,
        public ?string $unreadableReason = null,
        public ?string $summary = null,
    ) {}

    public static function unreadable(string $reason): self
    {
        return new self(null, $reason);
    }
}

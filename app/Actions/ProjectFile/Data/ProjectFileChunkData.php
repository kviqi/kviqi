<?php

namespace App\Actions\ProjectFile\Data;

use App\Models\ProjectFileChunk;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One part of a file's text, by number. */
#[TypeScript]
class ProjectFileChunkData extends Data
{
    public function __construct(
        public readonly int $number,
        public readonly ?string $heading,
        public readonly string $content,
    ) {}

    public static function fromModel(ProjectFileChunk $chunk): self
    {
        return new self(number: $chunk->number, heading: $chunk->heading, content: $chunk->content);
    }
}

<?php

namespace App\Actions\Repository\Data;

use App\Models\AiRepository;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A repository as the container repository picker shows it.
 */
#[TypeScript]
class RepositoryOptionData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly string $default_branch,
    ) {}

    public static function fromModel(AiRepository $repository): self
    {
        return new self(
            public_id: $repository->public_id,
            name: $repository->name,
            default_branch: $repository->default_branch,
        );
    }
}

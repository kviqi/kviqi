<?php

namespace App\Actions\Repository\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The container's linked repository, and the stack's repositories to pick from.
 */
#[TypeScript]
class ContainerRepositoryData extends Data
{
    /**
     * @param  array<int, RepositoryOptionData>  $repositories
     */
    public function __construct(
        public readonly ?RepositoryOptionData $repository,
        public readonly array $repositories,
    ) {}
}

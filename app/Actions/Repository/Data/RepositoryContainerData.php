<?php

namespace App\Actions\Repository\Data;

use App\Enums\ContainerType;
use App\Models\Container;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A container a repository is linked to.
 */
#[TypeScript]
class RepositoryContainerData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ContainerType $type,
    ) {}

    public static function fromModel(Container $container): self
    {
        return new self(
            public_id: $container->public_id,
            name: $container->name,
            type: $container->type,
        );
    }
}

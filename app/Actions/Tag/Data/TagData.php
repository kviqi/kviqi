<?php

namespace App\Actions\Tag\Data;

use App\Enums\TagColor;
use App\Enums\TagScope;
use App\Models\Tag;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class TagData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly TagColor $color,
        public readonly TagScope $scope,
        public readonly ?string $container_public_id,
        public readonly string $stack_public_id,
    ) {}

    public static function fromModel(Tag $tag): self
    {
        $tag->loadMissing(['container', 'stack']);

        return new self(
            public_id: $tag->public_id,
            name: $tag->name,
            color: $tag->color,
            scope: $tag->container_id === null ? TagScope::Global : TagScope::Local,
            container_public_id: $tag->container?->public_id,
            stack_public_id: $tag->stack->public_id,
        );
    }
}

<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerType;
use App\Models\Container;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerSummaryData extends Data
{
    public const string HIDDEN_NAME = 'Private container';

    public function __construct(
        public readonly string $public_id,
        public readonly ContainerType $type,
        public readonly string $name,
        public readonly bool $is_ended,
        public readonly bool $is_hidden = false,
    ) {}

    /**
     * A hidden container keeps its public id and type, so the task still saves against
     * it, but its name is not shown to a viewer who cannot see it.
     */
    public static function fromModel(Container $container, bool $isHidden = false): self
    {
        return new self(
            public_id: $container->public_id,
            type: $container->type,
            name: $isHidden ? self::HIDDEN_NAME : $container->name,
            is_ended: $container->hasEnded(),
            is_hidden: $isHidden,
        );
    }

    /**
     * The container as a viewer sees it: hidden unless it is in `$visibleContainerIds`
     * (null means the viewer sees every container).
     *
     * @param  list<int>|null  $visibleContainerIds
     */
    public static function forViewer(Container $container, ?array $visibleContainerIds): self
    {
        return self::fromModel(
            $container,
            isHidden: $visibleContainerIds !== null && ! in_array((int) $container->id, $visibleContainerIds, true),
        );
    }
}

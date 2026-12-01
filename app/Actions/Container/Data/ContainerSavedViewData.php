<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerView;
use App\Models\ContainerSavedView;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerSavedViewData extends Data
{
    public function __construct(
        public readonly string $public_id,
        public readonly string $name,
        public readonly ContainerView $layout,
        public readonly ContainerTaskFilterData $filters,
    ) {}

    public static function fromModel(ContainerSavedView $view): self
    {
        return new self(
            public_id: $view->public_id,
            name: $view->name,
            layout: $view->layout,
            filters: ContainerTaskFilterData::from($view->filters ?? []),
        );
    }
}

<?php

namespace App\Actions\ContainerBrief\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ContainerBriefStateData extends Data
{
    /**
     * @param  DataCollection<int, ContainerBriefData>  $history
     */
    public function __construct(
        public readonly bool $can_run,
        public readonly ?ContainerBriefData $pending,
        public readonly ?ContainerBriefData $latest,
        #[DataCollectionOf(ContainerBriefData::class)]
        public readonly DataCollection $history,
    ) {}
}

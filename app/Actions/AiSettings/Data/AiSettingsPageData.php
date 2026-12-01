<?php

namespace App\Actions\AiSettings\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AiSettingsPageData extends Data
{
    /**
     * @param  DataCollection<int, AiProviderOptionData>  $providers
     */
    public function __construct(
        public readonly AiSettingsData $settings,
        #[DataCollectionOf(AiProviderOptionData::class)]
        public readonly DataCollection $providers,
    ) {}
}

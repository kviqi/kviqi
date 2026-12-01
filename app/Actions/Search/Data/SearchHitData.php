<?php

namespace App\Actions\Search\Data;

use App\Enums\SearchHitType;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SearchHitData extends Data
{
    public function __construct(
        public readonly SearchHitType $type,
        public readonly string $public_id,
        public readonly string $title,
        public readonly ?string $subtitle,
        public readonly ?string $task_public_id,
        public readonly ?string $container_public_id,
        public readonly ?bool $is_completed,
        public readonly ?string $snippet,
    ) {}
}

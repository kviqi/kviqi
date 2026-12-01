<?php

namespace App\Actions\StatusSet\Data;

use App\Enums\StatusType;
use App\Models\Status;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StatusData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly ?string $color,
        public readonly int $sort_order,
        public readonly StatusType $type,
    ) {}

    public static function fromModel(Status $status): self
    {
        return new self(
            key: $status->key,
            name: $status->name,
            color: $status->color,
            sort_order: $status->sort_order,
            type: $status->type,
        );
    }
}

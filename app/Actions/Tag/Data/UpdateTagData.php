<?php

namespace App\Actions\Tag\Data;

use App\Enums\TagColor;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class UpdateTagData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly TagColor $color,
    ) {}

    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'color' => ['bail', 'required', 'string', 'in:red,orange,yellow,green,blue,purple,pink,gray'],
        ];
    }
}

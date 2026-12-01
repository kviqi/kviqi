<?php

namespace App\Actions\StatusSet\Data;

use App\Actions\Shared\Helpers\GenerateStackKey;
use App\Enums\StatusType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class UpsertStatusData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $color,
        public readonly int $sort_order,
        public readonly StatusType $type,
        public readonly ?string $key = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'type' => ['required', 'string', Rule::enum(StatusType::class)],
            'key' => ['nullable', 'string', 'min:'.GenerateStackKey::MIN_LENGTH, 'max:'.GenerateStackKey::MAX_LENGTH, GenerateStackKey::FORMAT_RULE],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'sort_order' => 0,
            'type' => StatusType::Active->value,
        ];
    }
}

<?php

namespace App\Actions\StatusSet\Data;

use App\Actions\Shared\Helpers\GenerateStackKey;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class UpsertStatusSetData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $key = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'key' => ['nullable', 'string', 'min:'.GenerateStackKey::MIN_LENGTH, 'max:'.GenerateStackKey::MAX_LENGTH, GenerateStackKey::FORMAT_RULE],
        ];
    }
}

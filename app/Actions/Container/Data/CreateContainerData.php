<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerType;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreateContainerData extends Data
{
    public function __construct(
        #[In('project', 'list')]
        public readonly string $type,
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $status_set_key,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
    ) {}

    public function containerType(): ContainerType
    {
        return ContainerType::from($this->type);
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'type' => ['bail', 'required', 'string', 'in:project,list'],
            'name' => ['bail', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status_set_key' => ['bail', 'required', 'string', 'max:64'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(mixed ...$args): array
    {
        return [
            'type.in' => 'Sprint containers must be created through a sprint series. Use POST /api/v1/sprint-series instead.',
        ];
    }
}

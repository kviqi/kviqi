<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerView;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SaveContainerViewData extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ContainerView $layout,
        public readonly ContainerTaskFilterData $filters,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $properties['filters'] ??= [];

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:80'],
            'layout' => ['bail', 'required', 'string', 'in:list,board'],
            'filters' => ['nullable', 'array'],
            ...self::prefixedFilterRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function prefixedFilterRules(): array
    {
        $rules = [];

        foreach (ContainerTaskFilterData::rules() as $field => $fieldRules) {
            $rules['filters.'.$field] = $fieldRules;
        }

        return $rules;
    }
}

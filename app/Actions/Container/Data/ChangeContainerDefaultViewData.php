<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerView;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class ChangeContainerDefaultViewData extends Data
{
    public function __construct(
        public readonly ContainerView $default_view,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'default_view' => ['bail', 'required', 'string', 'in:list,board'],
        ];
    }
}

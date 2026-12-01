<?php

namespace App\Actions\StatusSet\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class ReorderStatusesData extends Data
{
    /**
     * @param  list<string>  $open
     * @param  list<string>  $active
     * @param  list<string>  $closed
     * @param  list<string>  $done
     */
    public function __construct(
        public readonly array $open,
        public readonly array $active,
        public readonly array $closed,
        public readonly array $done,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'open' => ['present', 'array'],
            'open.*' => ['required', 'string', 'max:64'],
            'active' => ['present', 'array'],
            'active.*' => ['required', 'string', 'max:64'],
            'closed' => ['present', 'array'],
            'closed.*' => ['required', 'string', 'max:64'],
            'done' => ['present', 'array'],
            'done.*' => ['required', 'string', 'max:64'],
        ];
    }
}

<?php

namespace App\Actions\Container\Data;

use App\Enums\ContainerVisibility;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class UpdateContainerData extends Data
{
    /**
     * @param  array<int, string>  $user_emails
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $description,
        public readonly string $status_set_key,
        public readonly ?string $start_date,
        public readonly ?string $end_date,
        public readonly ContainerVisibility|Optional $visibility = new Optional,
        public readonly bool|Optional $show_description = new Optional,
        public readonly bool|Optional $show_done_by_default = new Optional,
        public readonly ?string $new_status_set_name = null,
        public readonly bool $sync_users = false,
        public readonly array $user_emails = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status_set_key' => ['bail', 'required', 'string', 'max:64'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'visibility' => ['sometimes', 'string', Rule::enum(ContainerVisibility::class)],
            'show_description' => ['sometimes', 'boolean'],
            'show_done_by_default' => ['sometimes', 'boolean'],
            'new_status_set_name' => ['nullable', 'string', 'max:255'],
            'sync_users' => ['sometimes', 'boolean'],
            'user_emails' => ['nullable', 'array'],
            'user_emails.*' => ['required', 'string', 'email'],
        ];
    }
}

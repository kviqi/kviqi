<?php

namespace App\Actions\Container\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;

class SyncContainerUsersData extends Data
{
    /**
     * @param  array<int, string>  $user_emails
     */
    public function __construct(
        public readonly array $user_emails,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'user_emails' => ['required', 'array'],
            'user_emails.*' => ['required', 'string', 'email', 'exists:users,email'],
        ];
    }
}

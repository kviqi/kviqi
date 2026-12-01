<?php

namespace App\Actions\DeviceSignIn\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class PollDeviceSignInData extends Data
{
    public function __construct(
        public readonly string $device_code,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'device_code' => ['bail', 'required', 'string', 'max:255'],
        ];
    }
}

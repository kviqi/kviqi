<?php

namespace App\Actions\DeviceSignIn\Data;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class StartDeviceSignInData extends Data
{
    public function __construct(
        public readonly string $device_name,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        return [
            'device_name' => ['bail', 'required', 'string', 'max:100', 'not_regex:/\p{C}/u'],
        ];
    }
}

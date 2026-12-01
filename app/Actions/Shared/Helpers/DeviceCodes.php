<?php

namespace App\Actions\Shared\Helpers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The device-code flow shared by runtime pairing and desktop sign-in: a program gets a secret
 * device code to poll with, and shows a short user code that a person approves in the browser.
 */
class DeviceCodes
{
    public const int LIFETIME_MINUTES = 10;

    public const int POLL_AFTER_SECONDS = 5;

    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
    ) {}

    /**
     * A new secret device code. Only its hash is stored.
     */
    public function newDeviceCode(): string
    {
        return Str::random(64);
    }

    public static function hash(string $deviceCode): string
    {
        return hash('sha256', $deviceCode);
    }

    /**
     * An 8-character user code that no row of the model has yet.
     *
     * @param  class-string<Model>  $model
     */
    public function uniqueUserCode(string $model): string
    {
        do {
            $userCode = Str::upper($this->generatePublicId->candidate(8));
        } while ($model::query()->where('user_code', $userCode)->exists());

        return $userCode;
    }

    /**
     * Codes are shown in upper case, and people may type them with spaces or a dash.
     */
    public static function normalizeUserCode(string $userCode): string
    {
        return Str::upper((string) preg_replace('/[\s-]+/', '', $userCode));
    }
}

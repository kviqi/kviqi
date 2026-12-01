<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Like the `encrypted` cast, but a stored value that no longer decrypts (for example after the
 * app key changed) reads as null instead of throwing. Dirty checks compare the raw stored
 * values, so an unreadable value can be overwritten.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class LenientEncrypted implements CastsAttributes
{
    /**
     * Decrypt the stored value, or null when there is none or it cannot be decrypted.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * Encrypt the value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Crypt::encryptString((string) $value);
    }
}

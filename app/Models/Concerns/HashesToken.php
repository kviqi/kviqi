<?php

namespace App\Models\Concerns;

/**
 * For a model that keeps only the sha256 hash of a secret token. Tokens are looked up by their
 * hash, never compared as text.
 */
trait HashesToken
{
    /**
     * The stored hash of a token.
     */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}

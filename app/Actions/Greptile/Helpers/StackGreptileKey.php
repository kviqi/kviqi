<?php

namespace App\Actions\Greptile\Helpers;

use App\Models\StackGreptileSetting;

class StackGreptileKey
{
    /**
     * The stack's decrypted Greptile API key, or null when none is stored or it cannot be decrypted.
     */
    public function forStack(int $stackId): ?string
    {
        $apiKey = StackGreptileSetting::query()->where('stack_id', $stackId)->value('api_key');

        return filled($apiKey) ? $apiKey : null;
    }
}

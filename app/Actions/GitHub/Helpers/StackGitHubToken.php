<?php

namespace App\Actions\GitHub\Helpers;

use App\Models\StackGitHubSetting;

class StackGitHubToken
{
    /**
     * The stack's decrypted GitHub read token, or null when none is stored or it cannot be decrypted.
     */
    public function forStack(int $stackId): ?string
    {
        $token = StackGitHubSetting::query()->where('stack_id', $stackId)->value('token');

        return filled($token) ? $token : null;
    }
}

<?php

namespace App\Actions\ApiToken;

use App\Actions\ApiToken\Data\ApiTokenData;
use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Sanctum\PersonalAccessToken;

class ListApiTokens
{
    /**
     * Return all personal API tokens for the given user, ordered by creation date descending.
     * Token values are never included.
     *
     * @return Collection<int, ApiTokenData>
     */
    public function handle(User $user): Collection
    {
        return $user->tokens()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PersonalAccessToken $token) => ApiTokenData::fromModel($token));
    }
}

<?php

namespace App\Actions\McpConnection\Helpers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Passport\Token;

class ConnectedAppTokens
{
    /**
     * The person's OAuth access tokens that still let an app in: unrevoked, and either
     * unexpired or with a live refresh token to get a new one.
     *
     * @return Builder<Token>
     */
    public function query(User $user): Builder
    {
        return Token::query()
            ->where('user_id', $user->getKey())
            ->where('revoked', false)
            ->where(fn (Builder $live) => $live
                ->where('expires_at', '>', now())
                ->orWhereHas('refreshToken', fn (Builder $refresh) => $refresh
                    ->where('revoked', false)
                    ->where('expires_at', '>', now())));
    }
}

<?php

namespace App\Actions\Stack\Helpers;

use App\Actions\AgentRuntime\RevokeRuntime;
use App\Models\AiRuntime;
use App\Models\AiRuntimePairing;
use App\Models\DeviceSignIn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AuthCode;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

class RevokeUserAccess
{
    public function __construct(
        private readonly RevokeRuntime $revokeRuntime,
    ) {}

    /**
     * Sign the person out everywhere: browser sessions, API tokens, AI apps signed in over
     * OAuth, approved sign-ins and install tokens not yet used, and their own machines.
     * Shared machines belong to the stack, so they keep running.
     */
    public function handle(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();

        $user->tokens()->delete();

        RefreshToken::query()
            ->whereIn('access_token_id', Token::query()->where('user_id', $user->id)->select('id'))
            ->update(['revoked' => true]);
        Token::query()->where('user_id', $user->id)->update(['revoked' => true]);
        AuthCode::query()->where('user_id', $user->id)->update(['revoked' => true]);

        DeviceSignIn::query()->where('approved_by', $user->id)->delete();
        AiRuntimePairing::query()->where('approved_by', $user->id)->whereNull('runtime_id')->delete();

        AiRuntime::query()
            ->where('owner_user_id', $user->id)
            ->where('is_shared', false)
            ->whereNull('revoked_at')
            ->each(fn (AiRuntime $runtime) => $this->revokeRuntime->handle($runtime));
    }
}

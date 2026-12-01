<?php

namespace App\Http\Controllers\Api;

use App\Actions\Conversation\Data\PostChannelHookMessageData;
use App\Actions\Conversation\PostChannelHookMessage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Where a tool connected to a channel posts, with its key as a bearer token or in the URL. The
 * key opens this route only: it is not a Sanctum token.
 */
class ChannelHookController extends Controller
{
    public function __construct(
        private readonly PostChannelHookMessage $postChannelHookMessage,
    ) {}

    /**
     * Post `{"text": "..."}` to the key's channel, as a Slack incoming webhook takes it. The key is
     * checked before the body, so a wrong or revoked key always gets a 401.
     */
    public function store(Request $request, ?string $key = null): JsonResponse
    {
        $tool = $this->postChannelHookMessage->findTool((string) ($key ?? $request->bearerToken()));

        if ($tool === null) {
            return response()->json(['ok' => false, 'error' => 'invalid_token'], 401);
        }

        $this->postChannelHookMessage->handle($tool, PostChannelHookMessageData::validateAndCreate($request->all()));

        return response()->json(['ok' => true]);
    }
}

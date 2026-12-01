<?php

namespace App\Actions\Conversation\Data;

use App\Enums\ConversationNotifications;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SetConversationNotificationsData extends Data
{
    public function __construct(
        public readonly ConversationNotifications $notifications,
    ) {}
}

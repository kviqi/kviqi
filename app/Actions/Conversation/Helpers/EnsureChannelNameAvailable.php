<?php

namespace App\Actions\Conversation\Helpers;

use App\Enums\ConversationKind;
use App\Models\Conversation;
use Illuminate\Validation\ValidationException;

/**
 * A channel's name is unique in the stack among channels, whatever its case. `ChannelData` has
 * already trimmed it and dropped a leading `#`.
 */
class EnsureChannelNameAvailable
{
    /**
     * @throws ValidationException when another channel in the stack has the name
     */
    public function handle(int $stackId, string $name, ?int $ignoreConversationId = null): void
    {
        $isTaken = Conversation::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId)
            ->where('kind', ConversationKind::Channel->value)
            ->whereRaw('lower(title) = ?', [mb_strtolower($name)])
            ->when($ignoreConversationId !== null, fn ($query) => $query->whereKeyNot($ignoreConversationId))
            ->exists();

        if ($isTaken) {
            throw $this->taken();
        }
    }

    /**
     * The error for a name another channel has, also when two people save the same name at once
     * and the unique index refuses the second.
     */
    public function taken(): ValidationException
    {
        return ValidationException::withMessages([
            'name' => ['A channel with this name already exists.'],
        ]);
    }
}

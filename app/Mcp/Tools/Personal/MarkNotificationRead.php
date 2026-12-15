<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Activity\MarkActivityGroupRead;
use App\Actions\Activity\MarkActivityGroupUnread;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('mark_notification_read')]
#[Description('Mark a row of your For you inbox read, every notification about its task, or new again with read false. It stays in the inbox until you clear it. Use the key list_for_you gives a row.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class MarkNotificationRead extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()->description('The row\'s key, or a notification id.')->required(),
            'read' => $schema->boolean()->description('False marks it new again. Defaults to true.'),
        ];
    }

    public function handle(Request $request, MarkActivityGroupRead $markRead, MarkActivityGroupUnread $markUnread): ResponseFactory
    {
        $request->validate([
            'notification' => ['required', 'string', 'max:64'],
            'read' => ['sometimes', 'boolean'],
        ]);

        $isRead = (bool) $request->get('read', true);
        $id = $request->get('notification');

        $isRead ? $markRead->handle($this->person(), $id) : $markUnread->handle($this->person(), $id);

        return Response::structured(['read' => $isRead]);
    }
}

<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Activity\ArchiveActivityGroup;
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

#[Name('clear_notification')]
#[Description('Mark a row of your For you inbox done: every notification about its task is cleared, read, and moves to Done. Use the key list_for_you gives a row, or any notification id in it.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ClearNotification extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()->description('The row\'s key, or a notification id.')->required(),
        ];
    }

    public function handle(Request $request, ArchiveActivityGroup $archiveActivityGroup): ResponseFactory
    {
        $request->validate(['notification' => ['required', 'string', 'max:64']]);

        $archiveActivityGroup->handle($this->person(), $request->get('notification'));

        return Response::structured(['cleared' => true]);
    }
}

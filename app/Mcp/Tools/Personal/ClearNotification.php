<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Activity\ArchiveActivity;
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
#[Description('Clear one of your notifications from the For you page, marking it read. It stays in Cleared. Use the id list_for_you gives.')]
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
            'notification' => $schema->string()->description('The notification id.')->required(),
        ];
    }

    public function handle(Request $request, ArchiveActivity $archiveActivity): ResponseFactory
    {
        $request->validate(['notification' => ['required', 'string', 'max:64']]);

        $archiveActivity->handle($this->person(), $request->get('notification'));

        return Response::structured(['cleared' => true]);
    }
}

<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Export\StartPersonalExport;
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

#[Name('start_my_export')]
#[Description('Start exporting your own data as one zip: your profile and notification settings, your todos, comments, chat messages (direct ones too) and notes, the tasks assigned to you, and the agents, routines and files that are yours. It is built in the background; you get an email with a download link that only you can open, signed in, for 7 days.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class StartMyExport extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, StartPersonalExport $startPersonalExport): ResponseFactory
    {
        return Response::structured($startPersonalExport->handle($this->person())->toArray());
    }
}

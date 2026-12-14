<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Export\StartStackExport as StartStackExportAction;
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

#[Name('start_stack_export')]
#[Description('Stack admins: start exporting everything in the stack as one zip (projects, sprints, lists, tasks, subtasks, comments, group chats and channels, notes, agents, routines as JSON, plus project files). It is built in the background; you get an email with a download link that only you can open, signed in, for 7 days. Direct messages, personal todos and secrets are never included.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class StartStackExport extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function handle(Request $request, StartStackExportAction $startStackExport): ResponseFactory
    {
        $export = $startStackExport->handle($this->person());

        return Response::structured($export->toArray());
    }
}

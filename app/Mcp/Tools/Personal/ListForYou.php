<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ForYou\Data\ListForYouData;
use App\Actions\ForYou\ListForYou as ListForYouAction;
use App\Enums\ForYouView;
use App\Models\Todo;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_for_you')]
#[Description('Everything for you in one list, as the For you page shows it: what waits on you (agents\' questions and plans), your todos with the notification each came with, and updates that are only to read. Clear an update with clear_notification and finish a todo with complete_todo. '.self::UNTRUSTED_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListForYou extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'view' => $schema->string()
                ->enum(array_column(ForYouView::cases(), 'value'))
                ->description('Which slice to list. Defaults to everything.'),
            'project' => $schema->string()->description('Only what is about this project id.'),
        ];
    }

    public function handle(Request $request, ListForYouAction $listForYou): ResponseFactory
    {
        $this->authorize('viewAny', Todo::class);

        $data = ListForYouData::validateAndCreate(array_filter([
            'view' => $request->get('view'),
            'project' => $request->get('project'),
        ], fn (mixed $value): bool => $value !== null));

        return Response::structured($listForYou->handle($this->person(), $data)->toArray());
    }
}

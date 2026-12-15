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
#[Description('One list of the For you page. The inbox has one row for each task you were told about, with all its notifications, how many are unread, whether an agent waits on your answer, and the newest result an agent posted. Later holds what you put off, todos your own todos, done what you cleared or finished. A row\'s key is the id the row tools take: mark_notification_read, remind_me_later and clear_notification. Finish a todo with complete_todo. '.self::UNTRUSTED_CONTENT_NOTE)]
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
                ->description('Which list. Defaults to inbox.'),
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

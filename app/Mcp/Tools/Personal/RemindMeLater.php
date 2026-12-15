<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Activity\Data\RemindActivityGroupData;
use App\Actions\Activity\RemindActivityGroup;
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

#[Name('remind_me_later')]
#[Description('Put a row of your For you inbox off until a time: it waits under Later and comes back to the inbox as new then, or sooner when something new happens on its task. Leave remind_at out to bring it back now. Use the key list_for_you gives a row.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class RemindMeLater extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()->description('The row\'s key, or a notification id.')->required(),
            'remind_at' => $schema->string()->description('When it comes back, as an ISO 8601 date and time in the future.'),
        ];
    }

    public function handle(Request $request, RemindActivityGroup $remindActivityGroup): ResponseFactory
    {
        $request->validate(['notification' => ['required', 'string', 'max:64']]);

        $data = RemindActivityGroupData::validateAndCreate(['remind_at' => $request->get('remind_at')]);

        $remindActivityGroup->handle($this->person(), $request->get('notification'), $data);

        return Response::structured(['remind_at' => $data->remind_at]);
    }
}

<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Team\CreateTeam as CreateTeamAction;
use App\Actions\Team\Data\UpsertTeamData;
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

#[Name('create_team')]
#[Description('Stack admins only. Create a team.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreateTeam extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'key' => $schema->string()->description('A short key. Made from the name when left out.'),
        ];
    }

    public function handle(Request $request, CreateTeamAction $createTeam): ResponseFactory
    {
        $this->authorize('manage-teams');

        $data = UpsertTeamData::validateAndCreate(['name' => $request->get('name'), 'key' => $request->get('key')]);

        return Response::structured($createTeam->handle($this->person(), $data)->toArray());
    }
}

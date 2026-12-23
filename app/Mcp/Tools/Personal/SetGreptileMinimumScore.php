<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Greptile\Data\SetGreptileMinimumScoreData;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Actions\Greptile\SetGreptileMinimumScore as SetGreptileMinimumScoreAction;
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

#[Name('set_greptile_minimum_score')]
#[Description('Set the lowest Greptile score, from 1 to 5, that approves a pull request in the stack. Code review agents on Greptile ask for changes below it. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class SetGreptileMinimumScore extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'minimum_score' => $schema->integer()->min(1)->max(GreptileMinimumScore::HIGHEST)->description('5 approves only a 5/5 pull request.')->required(),
        ];
    }

    public function handle(Request $request, SetGreptileMinimumScoreAction $setGreptileMinimumScore): ResponseFactory
    {
        $this->authorize('manage-stack-github');

        $data = SetGreptileMinimumScoreData::validateAndCreate(['minimum_score' => $request->get('minimum_score')]);

        return Response::structured($setGreptileMinimumScore->handle($this->person(), $data)->toArray());
    }
}

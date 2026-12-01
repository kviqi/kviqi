<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\Repository\CreateRepository;
use App\Actions\Repository\Data\UpsertRepositoryData;
use App\Models\AiRepository;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('add_repository')]
#[Description('Stack admins only. Add a GitHub repository for coding agents. Its setup and test commands run on the machines of whoever runs a coding agent on it, so only add commands you trust.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class AddRepository extends AdminTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('owner/repo')->required(),
            'default_branch' => $schema->string(),
            'setup_commands' => $schema->array()->items($schema->string())->description('Run once when a working copy is made, such as "composer install".'),
            'test_commands' => $schema->array()->items($schema->string())->description('The only commands a coding agent may run, such as "php artisan test".'),
        ];
    }

    public function handle(Request $request, CreateRepository $createRepository): ResponseFactory
    {
        $this->authorize('create', AiRepository::class);

        $data = UpsertRepositoryData::validateAndCreate(Arr::only($request->all(), ['name', 'default_branch', 'setup_commands', 'test_commands']));

        return Response::structured($createRepository->handle($this->person(), $data)->toArray());
    }
}

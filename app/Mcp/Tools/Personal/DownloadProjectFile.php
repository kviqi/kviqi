<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\ProjectFile\DownloadProjectFile as DownloadProjectFileAction;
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

#[Name('download_project_file')]
#[Description('A link to download a project file, its current version or an older one. The link works for a few minutes, without signing in, so don\'t share it.')]
#[IsReadOnly]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DownloadProjectFile extends PersonalTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
            'version' => $schema->integer()->min(1)->description('An older version\'s number, from get_project_file.'),
        ];
    }

    public function handle(Request $request, DownloadProjectFileAction $downloadProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $version = $request->validate(['version' => ['nullable', 'integer', 'min:1']])['version'] ?? null;

        return Response::structured($downloadProjectFile->link($file, $version === null ? null : (int) $version)->toArray());
    }
}

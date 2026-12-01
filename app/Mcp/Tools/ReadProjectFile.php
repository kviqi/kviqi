<?php

namespace App\Mcp\Tools;

use App\Actions\ProjectFile\Data\ReadProjectFileData;
use App\Actions\ProjectFile\ReadProjectFile as ReadProjectFileAction;
use App\Enums\GatewayTool;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name(GatewayTool::ReadProjectFile->value)]
#[Description('Read a project file\'s text by its numbered parts, at most '.ReadProjectFileAction::MAX_CHUNKS.' at a time: from_chunk to to_chunk. With neither, a short file comes whole and a long one from its start; has_more says there is more to read. A file kviqi can\'t read has no text. '.self::FILE_CONTENT_NOTE)]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ReadProjectFile extends KviqiTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'file' => $schema->string()->description('The file id.')->required(),
            'from_chunk' => $schema->integer()->min(1)->description('The first part to read, from 1.'),
            'to_chunk' => $schema->integer()->min(1)->description('The last part to read.'),
        ];
    }

    public function handle(Request $request, ReadProjectFileAction $readProjectFile): ResponseFactory
    {
        $file = $this->access->projectFile($this->idArgument($request, 'file'));
        $data = ReadProjectFileData::validateAndCreate(array_filter($request->all(['from_chunk', 'to_chunk']), fn (mixed $value): bool => $value !== null));

        return Response::structured($readProjectFile->handle($file, $data)->toArray());
    }
}

<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\PersonalityPreset\DeletePersonalityPreset as DeletePersonalityPresetAction;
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

#[Name('delete_personality_preset')]
#[Description('Delete one of the workspace\'s personality presets. Agents made from it keep their instructions. Stack admins only. '.self::CONFIRM_FIRST_NOTE)]
#[IsReadOnly(false)]
#[IsDestructive]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class DeletePersonalityPreset extends PersonalityPresetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->presetArgumentSchema($schema);
    }

    public function handle(Request $request, DeletePersonalityPresetAction $deletePreset): ResponseFactory
    {
        $preset = $this->requestedPreset($request);
        $deletePreset->handle($preset);

        return Response::structured(['deleted' => $preset->public_id]);
    }
}

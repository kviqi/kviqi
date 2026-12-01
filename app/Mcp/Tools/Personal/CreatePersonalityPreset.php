<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\PersonalityPreset\CreatePersonalityPreset as CreatePersonalityPresetAction;
use App\Actions\PersonalityPreset\Data\PersonalityPresetData;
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

#[Name('create_personality_preset')]
#[Description('Add a personality preset to the workspace: instructions anyone can start an agent from. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent(false)]
#[IsOpenWorld(false)]
class CreatePersonalityPreset extends PersonalityPresetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->presetFieldsSchema($schema);
    }

    public function handle(Request $request, CreatePersonalityPresetAction $createPreset): ResponseFactory
    {
        $this->authorize('manage-personality-presets');

        return Response::structured(PersonalityPresetData::fromModel($createPreset->handle($this->person(), $this->presetData($request)))->toArray());
    }
}

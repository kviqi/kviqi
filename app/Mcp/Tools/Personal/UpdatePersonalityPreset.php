<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\PersonalityPreset\Data\PersonalityPresetData;
use App\Actions\PersonalityPreset\UpdatePersonalityPreset as UpdatePersonalityPresetAction;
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

#[Name('update_personality_preset')]
#[Description('Change one of the workspace\'s personality presets. Only the fields you give change. Agents already made from it keep their instructions. Stack admins only.')]
#[IsReadOnly(false)]
#[IsDestructive(false)]
#[IsIdempotent]
#[IsOpenWorld(false)]
class UpdatePersonalityPreset extends PersonalityPresetTool
{
    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [...$this->presetArgumentSchema($schema), ...$this->presetFieldsSchema($schema)];
    }

    public function handle(Request $request, UpdatePersonalityPresetAction $updatePreset): ResponseFactory
    {
        $preset = $this->requestedPreset($request);

        return Response::structured(PersonalityPresetData::fromModel($updatePreset->handle($preset, $this->presetData($request, $preset)))->toArray());
    }
}

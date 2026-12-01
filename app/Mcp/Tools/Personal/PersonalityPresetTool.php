<?php

namespace App\Mcp\Tools\Personal;

use App\Actions\PersonalityPreset\Data\SavePersonalityPresetData;
use App\Models\PersonalityPreset;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;

/**
 * A tool on the workspace's personality presets, which stack admins manage.
 */
abstract class PersonalityPresetTool extends AdminTool
{
    /**
     * The `preset` argument.
     *
     * @return array<string, mixed>
     */
    protected function presetArgumentSchema(JsonSchema $schema): array
    {
        return ['preset' => $schema->string()->description('The preset id, from list_personality_presets.')->required()];
    }

    /**
     * The fields of a preset.
     *
     * @return array<string, mixed>
     */
    protected function presetFieldsSchema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('What it is called when picking one.'),
            'instructions' => $schema->string()->description('The instructions it fills in.'),
        ];
    }

    /**
     * The workspace preset the `preset` argument names.
     *
     * @throws AuthorizationException|ValidationException
     */
    protected function requestedPreset(Request $request): PersonalityPreset
    {
        $preset = $this->requested($request, PersonalityPreset::class, 'preset');
        $this->authorize('manage-personality-presets');

        return $preset;
    }

    /**
     * @throws ValidationException
     */
    protected function presetData(Request $request, ?PersonalityPreset $preset = null): SavePersonalityPresetData
    {
        return SavePersonalityPresetData::validateAndCreate([
            'name' => $request->get('name', $preset?->name),
            'instructions' => $request->get('instructions', $preset?->instructions),
        ]);
    }
}

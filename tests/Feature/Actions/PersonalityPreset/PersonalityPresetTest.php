<?php

use App\Actions\PersonalityPreset\CreatePersonalityPreset;
use App\Actions\PersonalityPreset\Data\SavePersonalityPresetData;
use App\Actions\PersonalityPreset\DeletePersonalityPreset;
use App\Actions\PersonalityPreset\ListPersonalityPresets;
use App\Actions\PersonalityPreset\UpdatePersonalityPreset;
use App\Models\PersonalityPreset;
use App\Models\User;

/**
 * @return array<string, mixed>
 */
function presetFixture(): array
{
    $fixture = taskFixture();
    $fixture['member'] = User::factory()->create(['stack_id' => $fixture['stack']->id]);

    return $fixture;
}

function presetData(string $name, string $instructions = 'Answer in Danish.'): SavePersonalityPresetData
{
    return SavePersonalityPresetData::validateAndCreate(['name' => $name, 'instructions' => $instructions]);
}

function addPreset(User $admin, string $name, string $instructions = 'Answer in Danish.'): PersonalityPreset
{
    return app(CreatePersonalityPreset::class)->handle($admin, presetData($name, $instructions));
}

describe('personality presets', function (): void {
    it('lists kviqi\'s presets, and the workspace\'s by name but no other workspace\'s', function (): void {
        $fixture = presetFixture();
        addPreset($fixture['user'], 'Support tone');
        addPreset($fixture['user'], 'Danish');
        addPreset(presetFixture()['user'], 'Elsewhere');

        $presets = app(ListPersonalityPresets::class)->handle($fixture['member']);

        expect($presets->built_in)->not->toBeEmpty()
            ->and(collect($presets->built_in)->pluck('public_id')->unique()->all())->toBe([null])
            ->and(collect($presets->workspace)->pluck('name')->all())->toBe(['Danish', 'Support tone']);
    });

    it('adds and changes a preset, trimmed, and refuses a name the workspace already has', function (): void {
        $fixture = presetFixture();
        $preset = addPreset($fixture['user'], '  Danish  ', '  Answer in Danish.  ');
        addPreset($fixture['user'], 'Formal Danish');

        app(UpdatePersonalityPreset::class)->handle($preset, presetData('Danish', 'Svar på dansk.'));

        expect($preset->fresh()->only(['name', 'instructions']))->toBe(['name' => 'Danish', 'instructions' => 'Svar på dansk.']);
        expectValidationError(fn () => app(UpdatePersonalityPreset::class)->handle($preset, presetData('Formal Danish')), 'name');
        expectValidationError(fn () => addPreset($fixture['user'], 'Danish'), 'name');
    });

    it('deletes a preset', function (): void {
        $fixture = presetFixture();
        $preset = addPreset($fixture['user'], 'Danish');

        app(DeletePersonalityPreset::class)->handle($preset);

        expect(PersonalityPreset::query()->whereKey($preset->id)->exists())->toBeFalse();
    });

    it('lets only stack admins manage presets, and gives everyone the presets on the agent pages', function (): void {
        $fixture = presetFixture();
        $preset = addPreset($fixture['user'], 'Danish');

        $this->actingAs($fixture['member']);
        $this->get(route('agents.index'))->assertOk()->assertInertia(fn ($page) => $page->where('personality_presets.workspace.0.name', 'Danish'));
        $this->get(route('personality-presets.index'))->assertForbidden();
        $this->post(route('personality-presets.store'), ['name' => 'Mine', 'instructions' => 'x'])->assertForbidden();
        $this->put(route('personality-presets.update', $preset), ['name' => 'Mine', 'instructions' => 'x'])->assertForbidden();
        $this->delete(route('personality-presets.destroy', $preset))->assertForbidden();

        $this->actingAs($fixture['user'])->get(route('personality-presets.index'))->assertOk();
    });
});

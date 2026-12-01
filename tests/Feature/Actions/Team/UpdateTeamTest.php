<?php

use App\Actions\Team\Data\UpsertTeamData;
use App\Actions\Team\UpdateTeam;
use App\Models\Stack;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

describe('UpdateTeam action', function (): void {
    it('renames a team and returns updated TeamData', function (): void {
        $team = Team::factory()->create();
        $newName = 'Updated Name '.uniqid();

        $result = app(UpdateTeam::class)->handle($team, UpsertTeamData::from(['name' => $newName]));

        expect($result->name)->toBe($newName);
        expect($result->key)->toBe($team->key);
        expect(Team::find($team->id)->name)->toBe($newName);
    });

    it('allows renaming a team to its own current name', function (): void {
        $team = Team::factory()->create();

        $result = app(UpdateTeam::class)->handle($team, UpsertTeamData::from(['name' => $team->name]));

        expect($result->name)->toBe($team->name);
    });

    it('throws a ValidationException when the name is taken by another team in the same stack', function (): void {
        $stack = Stack::factory()->create();
        $existingTeam = Team::factory()->create(['stack_id' => $stack->id]);
        $teamToUpdate = Team::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => app(UpdateTeam::class)->handle(
            $teamToUpdate,
            UpsertTeamData::from(['name' => $existingTeam->name])
        ))->toThrow(ValidationException::class);
    });
});

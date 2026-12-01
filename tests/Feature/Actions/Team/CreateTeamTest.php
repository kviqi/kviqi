<?php

use App\Actions\Team\CreateTeam;
use App\Actions\Team\Data\UpsertTeamData;
use App\Models\Stack;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

describe('CreateTeam action', function (): void {
    it('creates a team and returns TeamData', function (): void {
        $admin = User::factory()->stackAdmin()->create();
        $data = UpsertTeamData::from(['name' => 'Alpha Team '.uniqid()]);

        $result = app(CreateTeam::class)->handle($admin, $data);

        expect($result->name)->toBe($data->name);
        expect($result->key)->toBeString();
        expect($result->key)->not->toBeEmpty();
        expect(Team::where('stack_id', $admin->stack_id)->where('name', $data->name)->exists())->toBeTrue();
    });

    it('throws a ValidationException when the name is already taken in the same stack', function (): void {
        $stack = Stack::factory()->create();
        $admin = User::factory()->stackAdmin()->create(['stack_id' => $stack->id]);
        $team = Team::factory()->create(['stack_id' => $stack->id]);

        expect(fn () => app(CreateTeam::class)->handle($admin, UpsertTeamData::from(['name' => $team->name])))
            ->toThrow(ValidationException::class);
    });

    it('allows the same team name in different stacks', function (): void {
        $stackA = Stack::factory()->create();
        $stackB = Stack::factory()->create();
        $adminA = User::factory()->stackAdmin()->create(['stack_id' => $stackA->id]);
        $name = 'Shared Name '.uniqid();
        Team::factory()->create(['stack_id' => $stackB->id, 'name' => $name]);

        $result = app(CreateTeam::class)->handle($adminA, UpsertTeamData::from(['name' => $name]));

        expect($result->name)->toBe($name);
        expect(Team::where('stack_id', $stackA->id)->where('name', $name)->exists())->toBeTrue();
    });

    it('allows an explicit key on create', function (): void {
        $admin = User::factory()->stackAdmin()->create();

        $result = app(CreateTeam::class)->handle($admin, UpsertTeamData::from([
            'name' => 'Platform Team '.uniqid(),
            'key' => 'platform',
        ]));

        expect($result->key)->toBe('platform');
    });

    it('fails validation when name is missing', function (): void {
        expect(fn () => UpsertTeamData::validateAndCreate([]))
            ->toThrow(ValidationException::class);
    });
});

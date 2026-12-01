<?php

use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Enums\ContainerType;
use App\Models\SprintSeries;
use App\Models\StatusSet;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

describe('CreateSprintSeries action', function (): void {
    it('creates a series and first sprint atomically for a stack member', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-02'));

        $fixture = sprintSeriesFixture();

        $data = CreateSprintSeriesData::from([
            'name' => 'Product Sprints '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => 'Sprint 1',
        ]);

        $result = app(CreateSprintSeries::class)->handle($fixture['member'], $data);

        expect($result->public_id)->toHaveLength(8);
        expect($result->length_days)->toBe(14);
        expect($result->latest_sprint)->not->toBeNull();
        expect($result->latest_sprint->name)->toBe('Sprint 1');
        expect($result->needs_next_sprint)->toBeFalse();

        $series = SprintSeries::where('public_id', $result->public_id)->firstOrFail();
        $sprint = $series->latestSprint;

        expect($sprint->type)->toBe(ContainerType::Sprint);
        expect($sprint->series_sequence)->toBe(1);
        expect($sprint->start_date->toDateString())->toBe('2026-07-01');
        expect($sprint->end_date->toDateString())->toBe('2026-07-14');
        expect($sprint->users()->where('users.id', $fixture['member']->id)->exists())->toBeTrue();

        Date::setTestNow();
    });

    it('rejects a status set from another stack', function (): void {
        $fixture = sprintSeriesFixture();
        $otherSet = StatusSet::factory()->create();

        $data = CreateSprintSeriesData::from([
            'name' => 'Invalid '.uniqid(),
            'status_set_key' => $otherSet->key,
            'start_date' => '2026-07-01',
            'length_days' => null,
            'first_sprint_name' => null,
        ]);

        expect(fn () => app(CreateSprintSeries::class)->handle($fixture['member'], $data))
            ->toThrow(ValidationException::class);
    });

    it('rejects duplicate series names within a stack', function (): void {
        $fixture = sprintSeriesFixture();
        $name = 'Duplicate '.uniqid();

        $data = CreateSprintSeriesData::from([
            'name' => $name,
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => null,
            'first_sprint_name' => null,
        ]);

        app(CreateSprintSeries::class)->handle($fixture['member'], $data);

        expect(fn () => app(CreateSprintSeries::class)->handle($fixture['member'], $data))
            ->toThrow(ValidationException::class);
    });
});

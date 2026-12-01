<?php

use App\Actions\SprintSeries\CreateNextSprintInSeries;
use App\Actions\SprintSeries\CreateSprintSeries;
use App\Actions\SprintSeries\Data\CreateNextSprintInSeriesData;
use App\Actions\SprintSeries\Data\CreateSprintSeriesData;
use App\Actions\SprintSeries\GetSprintSeries;
use App\Models\Container;
use App\Models\SprintSeries;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

describe('CreateNextSprintInSeries action', function (): void {
    it('chains dates from the previous sprint end date regardless of today', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();

        $series = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Chain Test '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => 'Sprint 1',
        ]));

        $firstSprint = SprintSeries::where('public_id', $series->public_id)->firstOrFail()->latestSprint;
        $firstSprint->update(['end_date' => '2026-07-14']);
        $firstSprint->users()->sync([$fixture['member']->id]);

        $result = app(CreateNextSprintInSeries::class)->handle(
            $fixture['member'],
            SprintSeries::where('public_id', $series->public_id)->firstOrFail(),
            CreateNextSprintInSeriesData::from(['name' => 'Sprint 2']),
        );

        expect($result->start_date)->toBe('2026-07-15');
        expect($result->end_date)->toBe('2026-07-28');
        expect($result->name)->toBe('Sprint 2');

        Date::setTestNow();
    });

    it('allows planning the next sprint before the previous sprint has ended', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-10'));

        $fixture = sprintSeriesFixture();

        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Active Sprint '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => null,
        ]));

        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();

        $result = app(CreateNextSprintInSeries::class)->handle(
            $fixture['member'],
            $series,
            CreateNextSprintInSeriesData::from(['name' => null]),
        );

        expect($result->start_date)->toBe('2026-07-15');

        Date::setTestNow();
    });

    it('copies container membership from the previous sprint', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();
        $otherMember = User::factory()->create(['stack_id' => $fixture['stack']->id]);

        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Membership '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => null,
        ]));

        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
        $firstSprint = $series->latestSprint;
        $firstSprint->update(['end_date' => '2026-07-14']);
        $firstSprint->users()->sync([$fixture['member']->id, $otherMember->id]);

        $next = app(CreateNextSprintInSeries::class)->handle(
            $fixture['member'],
            $series,
            CreateNextSprintInSeriesData::from(['name' => null]),
        );

        $nextContainer = Container::where('public_id', $next->public_id)->firstOrFail();

        expect($nextContainer->users()->pluck('users.id')->sort()->values()->all())
            ->toBe(collect([$fixture['member']->id, $otherMember->id])->sort()->values()->all());

        Date::setTestNow();
    });
});

describe('GetSprintSeries needs_next_sprint', function (): void {
    it('is true when the latest sprint has ended and no current sprint exists', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-07-20'));

        $fixture = sprintSeriesFixture();

        $seriesData = app(CreateSprintSeries::class)->handle($fixture['member'], CreateSprintSeriesData::from([
            'name' => 'Needs Next '.uniqid(),
            'status_set_key' => $fixture['set']->key,
            'start_date' => '2026-07-01',
            'length_days' => 14,
            'first_sprint_name' => null,
        ]));

        $series = SprintSeries::where('public_id', $seriesData->public_id)->firstOrFail();
        $series->latestSprint->update(['end_date' => '2026-07-14']);

        $result = app(GetSprintSeries::class)->handle($series->fresh());

        expect($result->needs_next_sprint)->toBeTrue();

        Date::setTestNow();
    });
});

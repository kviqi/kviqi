<?php

use App\Actions\Routine\Data\RoutineScheduleData;
use App\Actions\Routine\Helpers\DescribeRoutineSchedule;
use App\Actions\Routine\Helpers\NextRoutineRunAt;
use App\Enums\RoutineFrequency;
use Carbon\CarbonImmutable;

/**
 * @param  list<int>|null  $days
 */
function routineSchedule(RoutineFrequency $frequency, string $timezone = 'UTC', ?string $time = null, ?int $interval = null, ?array $days = null, ?int $dayOfMonth = null): RoutineScheduleData
{
    return new RoutineScheduleData(frequency: $frequency, timezone: $timezone, time: $time, interval: $interval, days: $days, day_of_month: $dayOfMonth);
}

function nextRoutineRun(RoutineScheduleData $schedule, string $after): string
{
    return (new NextRoutineRunAt)->after($schedule, CarbonImmutable::parse($after))->toIso8601String();
}

describe('NextRoutineRunAt', function (): void {
    it('runs daily at the time, later today or else tomorrow', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Daily, time: '08:00');

        expect(nextRoutineRun($schedule, '2026-11-24T07:59:00Z'))->toBe('2026-11-24T08:00:00+00:00');
        expect(nextRoutineRun($schedule, '2026-11-24T08:00:00Z'))->toBe('2026-11-25T08:00:00+00:00');
    });

    it('runs every N hours on the hour, counted from midnight', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Hourly, interval: 3);

        expect(nextRoutineRun($schedule, '2026-11-24T07:10:00Z'))->toBe('2026-11-24T09:00:00+00:00');
        expect(nextRoutineRun($schedule, '2026-11-24T21:30:00Z'))->toBe('2026-11-25T00:00:00+00:00');
    });

    it('runs weekly on the given days only', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Weekly, time: '07:30', days: [1, 4]);

        // 2026-11-24 is a Tuesday: the next is Thursday, then Monday.
        expect(nextRoutineRun($schedule, '2026-11-24T12:00:00Z'))->toBe('2026-11-26T07:30:00+00:00');
        expect(nextRoutineRun($schedule, '2026-11-26T07:30:00Z'))->toBe('2026-11-30T07:30:00+00:00');
    });

    it('runs monthly on the day, clamped to a shorter month\'s last day', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Monthly, time: '09:00', dayOfMonth: 31);

        expect(nextRoutineRun($schedule, '2026-01-31T10:00:00Z'))->toBe('2026-02-28T09:00:00+00:00');
        expect(nextRoutineRun($schedule, '2028-01-31T10:00:00Z'))->toBe('2028-02-29T09:00:00+00:00');
        expect(nextRoutineRun($schedule, '2026-03-01T00:00:00Z'))->toBe('2026-03-31T09:00:00+00:00');
    });

    it('keeps the wall-clock time in its time zone across daylight saving changes', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Daily, 'Europe/Copenhagen', time: '08:00');

        // Copenhagen moves from UTC+1 to UTC+2 on 29 March 2026, and back on 25 October.
        expect(nextRoutineRun($schedule, '2026-03-28T12:00:00Z'))->toBe('2026-03-29T06:00:00+00:00');
        expect(nextRoutineRun($schedule, '2026-03-27T12:00:00Z'))->toBe('2026-03-28T07:00:00+00:00');
        expect(nextRoutineRun($schedule, '2026-10-24T12:00:00Z'))->toBe('2026-10-25T07:00:00+00:00');
    });

    it('runs a time in the spring gap an hour later that day', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Daily, 'Europe/Copenhagen', time: '02:30');

        // 02:30 doesn't exist on 29 March 2026 in Copenhagen; 03:30 local is 01:30 UTC.
        expect(nextRoutineRun($schedule, '2026-03-28T12:00:00Z'))->toBe('2026-03-29T01:30:00+00:00');
    });

    it('counts the day in the routine\'s time zone, not in UTC', function (): void {
        $schedule = routineSchedule(RoutineFrequency::Weekly, 'America/Los_Angeles', time: '20:00', days: [5]);

        // Friday 20:00 in Los Angeles is Saturday 04:00 UTC.
        expect(nextRoutineRun($schedule, '2026-11-24T00:00:00Z'))->toBe('2026-11-28T04:00:00+00:00');
    });
});

describe('DescribeRoutineSchedule', function (): void {
    it('says the schedule in plain words', function (RoutineScheduleData $schedule, string $words): void {
        expect((new DescribeRoutineSchedule)->handle($schedule))->toBe($words);
    })->with([
        'every hour' => [fn () => routineSchedule(RoutineFrequency::Hourly, interval: 1), 'Every hour'],
        'every 3 hours' => [fn () => routineSchedule(RoutineFrequency::Hourly, interval: 3), 'Every 3 hours'],
        'daily' => [fn () => routineSchedule(RoutineFrequency::Daily, time: '08:00'), 'Daily at 08:00'],
        'one weekday' => [fn () => routineSchedule(RoutineFrequency::Weekly, time: '08:00', days: [5]), 'Fridays at 08:00'],
        'two weekdays' => [fn () => routineSchedule(RoutineFrequency::Weekly, time: '07:30', days: [4, 1]), 'Mondays and Thursdays at 07:30'],
        'three weekdays' => [fn () => routineSchedule(RoutineFrequency::Weekly, time: '07:30', days: [1, 3, 5]), 'Mondays, Wednesdays and Fridays at 07:30'],
        'weekdays' => [fn () => routineSchedule(RoutineFrequency::Weekly, time: '09:00', days: [1, 2, 3, 4, 5]), 'Weekdays at 09:00'],
        'monthly' => [fn () => routineSchedule(RoutineFrequency::Monthly, time: '09:00', dayOfMonth: 1), 'Monthly on the 1st at 09:00'],
        'monthly 22nd' => [fn () => routineSchedule(RoutineFrequency::Monthly, time: '09:00', dayOfMonth: 22), 'Monthly on the 22nd at 09:00'],
        'monthly 11th' => [fn () => routineSchedule(RoutineFrequency::Monthly, time: '09:00', dayOfMonth: 11), 'Monthly on the 11th at 09:00'],
    ]);
});

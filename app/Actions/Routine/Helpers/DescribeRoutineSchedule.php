<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\Data\RoutineScheduleData;
use App\Enums\RoutineFrequency;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Number;

/**
 * A schedule in plain words: "Every 3 hours", "Daily at 08:00", "Fridays at 08:00",
 * "Mondays and Thursdays at 07:30" or "Monthly on the 1st at 09:00". The time zone is shown
 * apart from it.
 */
class DescribeRoutineSchedule
{
    public function handle(RoutineScheduleData $schedule): string
    {
        return match ($schedule->frequency) {
            RoutineFrequency::Hourly => (int) $schedule->interval <= 1 ? 'Every hour' : "Every {$schedule->interval} hours",
            RoutineFrequency::Daily => "Daily at {$schedule->time}",
            RoutineFrequency::Weekly => $this->weekdays($schedule->days ?? [])." at {$schedule->time}",
            RoutineFrequency::Monthly => 'Monthly on the '.Number::ordinal((int) $schedule->day_of_month)." at {$schedule->time}",
        };
    }

    /**
     * @param  list<int>  $days
     */
    private function weekdays(array $days): string
    {
        $days = array_values(array_unique($days));
        sort($days);

        if (count($days) === 7) {
            return 'Every day';
        }

        if ($days === [1, 2, 3, 4, 5]) {
            return 'Weekdays';
        }

        $names = array_map(fn (int $day): string => CarbonImmutable::getDays()[$day % 7].'s', $days);

        return Arr::join($names, ', ', ' and ');
    }
}

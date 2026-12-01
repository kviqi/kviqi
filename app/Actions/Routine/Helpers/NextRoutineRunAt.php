<?php

namespace App\Actions\Routine\Helpers;

use App\Actions\Routine\Data\RoutineScheduleData;
use App\Enums\RoutineFrequency;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * When a schedule next comes due. The maths happen in the schedule's own time zone, so
 * "daily at 08:00" stays at 08:00 on the wall clock across daylight saving changes. A time
 * that doesn't exist that day (in the spring gap) runs at the same minute an hour later.
 */
class NextRoutineRunAt
{
    /**
     * Enough days to reach a monthly schedule's next day, with room to spare.
     */
    private const int SEARCH_DAYS = 62;

    /**
     * The first time the schedule comes due strictly after `$after`, in UTC.
     */
    public function after(RoutineScheduleData $schedule, CarbonInterface $after): CarbonImmutable
    {
        $after = CarbonImmutable::instance($after)->utc();
        $day = $after->setTimezone($schedule->timezone)->startOfDay();

        for ($offset = 0; $offset <= self::SEARCH_DAYS; $offset++) {
            $date = $day->addDays($offset);

            foreach ($this->timesOn($schedule, $date) as $time) {
                $candidate = $time->utc();

                if ($candidate->greaterThan($after)) {
                    return $candidate;
                }
            }
        }

        throw new RuntimeException('The schedule never comes due.');
    }

    /**
     * The local times the schedule runs on this date, earliest first.
     *
     * @return list<CarbonImmutable>
     */
    private function timesOn(RoutineScheduleData $schedule, CarbonImmutable $date): array
    {
        return match ($schedule->frequency) {
            RoutineFrequency::Hourly => array_map(
                fn (int $hour): CarbonImmutable => $this->at($date, $hour, 0, $schedule->timezone),
                range(0, 23, max(1, (int) $schedule->interval)),
            ),
            RoutineFrequency::Daily => [$this->atTime($date, $schedule)],
            RoutineFrequency::Weekly => in_array($date->isoWeekday(), $schedule->days ?? [], true) ? [$this->atTime($date, $schedule)] : [],
            RoutineFrequency::Monthly => $date->day === min((int) $schedule->day_of_month, $date->daysInMonth) ? [$this->atTime($date, $schedule)] : [],
        };
    }

    private function atTime(CarbonImmutable $date, RoutineScheduleData $schedule): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', (string) $schedule->time));

        return $this->at($date, $hour, $minute, $schedule->timezone);
    }

    private function at(CarbonImmutable $date, int $hour, int $minute, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::create($date->year, $date->month, $date->day, $hour, $minute, 0, $timezone);
    }
}

<?php

namespace App\Actions\Task;

use App\Actions\Task\Data\ContainerTaskData;
use App\Actions\Task\Data\StatusSummaryData;
use App\Enums\StatusType;
use App\Models\Container;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\LaravelData\DataCollection;

class ListContainerStatusSummaries
{
    /**
     * @param  Collection<int, ContainerTaskData>  $tasks
     * @return DataCollection<int, StatusSummaryData>
     */
    public function handle(Container $container, Collection $tasks): DataCollection
    {
        $container->loadMissing('statusSet.statuses');

        $summaryMap = $container->statusSet->statuses
            ->mapWithKeys(fn ($status): array => [
                $status->key => [
                    'status_key' => $status->key,
                    'sprint_points_total' => 0,
                    'time_estimate_minutes_total' => 0,
                ],
            ])
            ->all();

        foreach ($tasks as $task) {
            if ($task->viewed_status->type === StatusType::Closed) {
                continue;
            }

            $statusKey = $task->viewed_status->key;

            if (! array_key_exists($statusKey, $summaryMap)) {
                continue;
            }

            $summaryMap[$statusKey]['sprint_points_total'] += $task->sprint_points ?? 0;
            $summaryMap[$statusKey]['time_estimate_minutes_total'] += $task->time_estimate_minutes ?? 0;
        }

        $summaries = collect($summaryMap)
            ->map(function (array $summary): StatusSummaryData {
                $splitEstimate = $this->splitEstimate($summary['time_estimate_minutes_total']);

                return new StatusSummaryData(
                    status_key: $summary['status_key'],
                    sprint_points_total: $summary['sprint_points_total'],
                    time_estimate_minutes_total: $summary['time_estimate_minutes_total'],
                    time_estimate_days_total: $splitEstimate['days'],
                    time_estimate_hours_total: $splitEstimate['hours'],
                    time_estimate_label: $this->formatEstimateLabel($splitEstimate['days'], $splitEstimate['hours']),
                );
            })
            ->values();

        return StatusSummaryData::collect($summaries, DataCollection::class);
    }

    /**
     * @return array{days: int, hours: int}
     */
    private function splitEstimate(int $minutes): array
    {
        $workDayMinutes = 8 * 60;
        $days = intdiv($minutes, $workDayMinutes);
        $remainingMinutes = $minutes % $workDayMinutes;
        $hours = (int) ceil($remainingMinutes / 60);

        if ($hours === 8) {
            return [
                'days' => $days + 1,
                'hours' => 0,
            ];
        }

        return [
            'days' => $days,
            'hours' => $hours,
        ];
    }

    private function formatEstimateLabel(int $days, int $hours): string
    {
        $parts = [];

        if ($days > 0) {
            $parts[] = $days.' '.Str::plural('day', $days);
        }

        if ($hours > 0 || $days === 0) {
            $parts[] = $hours.' '.Str::plural('hour', $hours);
        }

        return implode(' ', $parts);
    }
}

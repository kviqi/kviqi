<?php

namespace App\Enums;

use App\Actions\Routine\Data\RoutineScheduleData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine to start from: its name, instructions, suggested schedule and the built-in skill
 * it uses (`BuiltInRoutineSkills`). Each reports on one project, so a routine made from one
 * needs a scope.
 */
#[TypeScript]
enum RoutineTemplate: string
{
    case WeeklyProjectStatus = 'weekly_project_status';
    case DailyStaleTasks = 'daily_stale_tasks';
    case TasksWaitingForReview = 'tasks_waiting_for_review';
    case WeeklyFinishedWork = 'weekly_finished_work';

    public function label(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Weekly project status',
            self::DailyStaleTasks => 'Daily stale tasks',
            self::TasksWaitingForReview => 'Tasks waiting for review',
            self::WeeklyFinishedWork => 'Weekly finished work',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Every Friday morning: what got done, what\'s stuck and what\'s next in a project.',
            self::DailyStaleTasks => 'Every weekday morning: the project\'s open tasks nobody has touched for a week.',
            self::TasksWaitingForReview => 'Every weekday morning: the project\'s tasks waiting in a review status, oldest first.',
            self::WeeklyFinishedWork => 'Every Monday morning: what the project finished last week.',
        };
    }

    public function instructions(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Write this project\'s status: what got done this week, what\'s stuck, what\'s next.',
            self::DailyStaleTasks => 'List open tasks in this project that haven\'t changed in 7 days, oldest first, with who has them.',
            self::TasksWaitingForReview => 'List this project\'s tasks that wait in a review status, oldest first, with who has them.',
            self::WeeklyFinishedWork => 'Sum up the tasks this project finished last week, grouped by what they are about.',
        };
    }

    /**
     * The built-in skill it uses, from `resources/routine-skills/`.
     */
    public function skillName(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'project-status-report',
            self::DailyStaleTasks => 'stale-tasks',
            self::TasksWaitingForReview => 'review-queue',
            self::WeeklyFinishedWork => 'finished-work-summary',
        };
    }

    /**
     * The suggested schedule, in the person's time zone.
     */
    public function schedule(string $timezone): RoutineScheduleData
    {
        [$days, $time] = match ($this) {
            self::WeeklyProjectStatus => [[5], '08:00'],
            self::DailyStaleTasks => [[1, 2, 3, 4, 5], '08:00'],
            self::TasksWaitingForReview => [[1, 2, 3, 4, 5], '09:00'],
            self::WeeklyFinishedWork => [[1], '08:00'],
        };

        return new RoutineScheduleData(frequency: RoutineFrequency::Weekly, timezone: $timezone, time: $time, days: $days);
    }
}

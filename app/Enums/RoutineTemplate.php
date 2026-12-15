<?php

namespace App\Enums;

use App\Actions\Routine\Data\RoutinePermissionsData;
use App\Actions\Routine\Data\RoutineScheduleData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine to start from: its name, instructions, suggested schedule, delivery kind, default
 * permissions and the built-in skill it uses (`BuiltInRoutineSkills`). Each reports on or acts
 * in one project, so a routine made from one needs a scope.
 */
#[TypeScript]
enum RoutineTemplate: string
{
    case WeeklyProjectStatus = 'weekly_project_status';
    case DailyStandup = 'daily_standup';
    case WeeklyReportFile = 'weekly_report_file';
    case ChatActionItems = 'chat_action_items';
    case OverdueCheckIn = 'overdue_check_in';
    case DailyStaleTasks = 'daily_stale_tasks';
    case TasksWaitingForReview = 'tasks_waiting_for_review';
    case WeeklyFinishedWork = 'weekly_finished_work';

    public function label(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Weekly project status',
            self::DailyStandup => 'Daily project standup',
            self::WeeklyReportFile => 'Weekly report to files',
            self::ChatActionItems => 'Project chat to tasks',
            self::OverdueCheckIn => 'Overdue task check-in',
            self::DailyStaleTasks => 'Daily stale tasks',
            self::TasksWaitingForReview => 'Tasks waiting for review',
            self::WeeklyFinishedWork => 'Weekly finished work',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Every Friday morning: what got done, what\'s stuck and what\'s next in a project.',
            self::DailyStandup => 'Every weekday morning: a short project update emailed to you — what moved, what\'s blocked and what\'s up today.',
            self::WeeklyReportFile => 'Every Friday afternoon: write a dated Markdown status report and save it to the project\'s Files.',
            self::ChatActionItems => 'Every weekday evening: read the project\'s chat and propose tasks for action items that aren\'t tracked yet.',
            self::OverdueCheckIn => 'Every Monday morning: find overdue tasks in a project and propose a brief check-in comment on each.',
            self::DailyStaleTasks => 'Every weekday morning: the project\'s open tasks nobody has touched for a week.',
            self::TasksWaitingForReview => 'Every weekday morning: the project\'s tasks waiting in a review status, oldest first.',
            self::WeeklyFinishedWork => 'Every Monday morning: what the project finished last week.',
        };
    }

    public function instructions(): string
    {
        return match ($this) {
            self::WeeklyProjectStatus => 'Write this project\'s status: what got done this week, what\'s stuck, what\'s next.',
            self::DailyStandup => 'Write a short daily standup for this project: what moved since yesterday, anything blocked or overdue, and what\'s in progress today.',
            self::WeeklyReportFile => 'Write a weekly status report for this project and save it as a dated Markdown file in the project\'s Files.',
            self::ChatActionItems => 'Read today\'s messages in this project\'s chat, find any action items, bugs or follow-ups that aren\'t tracked as tasks yet, and propose tasks for them.',
            self::OverdueCheckIn => 'Find open overdue tasks in this project and propose a brief comment on each asking for a status update or a new due date.',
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
            self::DailyStandup => 'daily-standup',
            self::WeeklyReportFile => 'weekly-report-file',
            self::ChatActionItems => 'chat-action-items',
            self::OverdueCheckIn => 'overdue-check-in',
            self::DailyStaleTasks => 'stale-tasks',
            self::TasksWaitingForReview => 'review-queue',
            self::WeeklyFinishedWork => 'finished-work-summary',
        };
    }

    /**
     * The suggested delivery kind. Callers fall back to inbox when email isn't available.
     */
    public function deliveryKind(): RoutineDeliveryKind
    {
        return match ($this) {
            self::DailyStandup => RoutineDeliveryKind::Email,
            default => RoutineDeliveryKind::Inbox,
        };
    }

    /**
     * The suggested actions this template may take besides reading. Templates only suggest
     * `ask_first` — never `do_it` — so nothing changes without the owner's explicit choice.
     */
    public function permissions(): RoutinePermissionsData
    {
        return match ($this) {
            self::WeeklyReportFile => new RoutinePermissionsData(files: RoutinePermission::AskFirst),
            self::ChatActionItems => new RoutinePermissionsData(tasks: RoutinePermission::AskFirst),
            self::OverdueCheckIn => new RoutinePermissionsData(comment: RoutinePermission::AskFirst),
            default => new RoutinePermissionsData,
        };
    }

    /**
     * The suggested schedule, in the person's time zone.
     */
    public function schedule(string $timezone): RoutineScheduleData
    {
        [$days, $time] = match ($this) {
            self::WeeklyProjectStatus => [[5], '08:00'],
            self::DailyStandup => [[1, 2, 3, 4, 5], '08:00'],
            self::WeeklyReportFile => [[5], '16:00'],
            self::ChatActionItems => [[1, 2, 3, 4, 5], '17:00'],
            self::OverdueCheckIn => [[1], '09:00'],
            self::DailyStaleTasks => [[1, 2, 3, 4, 5], '08:00'],
            self::TasksWaitingForReview => [[1, 2, 3, 4, 5], '09:00'],
            self::WeeklyFinishedWork => [[1], '08:00'],
        };

        return new RoutineScheduleData(frequency: RoutineFrequency::Weekly, timezone: $timezone, time: $time, days: $days);
    }
}

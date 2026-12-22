<?php

namespace App\Mcp\Tools;

use App\Actions\Routine\Data\RoutineScheduleData;
use App\Enums\RoutineAction;
use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutineFrequency;
use App\Enums\RoutinePermission;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * How MCP tools take a routine's settings: the same arguments, and the same notes on the
 * schedule, May do and email, for the personal tools and the agent gateway's proposals
 * (`RoutineInput` reads them).
 */
final class RoutineToolSchema
{
    /**
     * How a schedule is written, for the descriptions.
     */
    public const string SCHEDULE_NOTE = 'A schedule is simple, not cron, and always has a time zone (an IANA name such as "Europe/Copenhagen"): {"frequency": "hourly", "interval": 3} runs every 3 hours on the hour, counted from midnight (interval 1, 2, 3, 4, 6, 8 or 12); {"frequency": "daily", "time": "08:00"}; {"frequency": "weekly", "days": [1, 4], "time": "07:30"} runs on Mondays and Thursdays (1 is Monday, 7 is Sunday); {"frequency": "monthly", "day_of_month": 1, "time": "09:00"} (a shorter month uses its last day). Never more often than every hour.';

    /**
     * How permissions work, for the descriptions.
     */
    public const string PERMISSIONS_NOTE = 'Reading is always on. Each action (comment, tasks, statuses, chat, email, files) is "off" (the run doesn\'t get the tool), "ask_first" (it becomes an approval card for the owner, decided with decide_approval) or "do_it" (done straight away). Everything starts off. Comment, tasks, statuses and files only work in the routine\'s scope, so they need one. Comment set to do_it also lets the run ask Greptile to review pull requests on those tasks with request_greptile_review; ask_first does not. Files lets the run save Markdown and text files it wrote, such as a weekly report, to the scope\'s files with save_project_file. Email lets the run write its own emails with send_email (such as one per supplier); set allowed_recipients to bound who it may write to. Example: {"comment": "do_it", "statuses": "ask_first", "email": "ask_first"}.';

    /**
     * When email works, for the descriptions.
     */
    public const string EMAIL_NOTE = 'Email (delivering to addresses, or the email action) works only when this kviqi server has a mailer; list_routines says so in settings.email_available. Emails come from kviqi with the owner as Reply-To.';

    /**
     * The settings of a routine, each optional, with the agent that does it when it can be picked.
     *
     * @return array<string, mixed>
     */
    public static function fields(JsonSchema $schema, bool $withAgent = true): array
    {
        return [
            ...($withAgent ? ['agent' => $schema->string()->description('The id of the agent that does it: a general agent the owner may use, from list_agents.')] : []),
            'name' => $schema->string()->description('A short name, such as "Weekly project status".'),
            'instructions' => $schema->string()->description('What it does each time, in plain words, such as "Write the status of this project: what got done, what\'s stuck, what\'s next".'),
            'schedule' => $schema->object([
                'frequency' => $schema->string()->enum(array_column(RoutineFrequency::cases(), 'value'))->required(),
                'timezone' => $schema->string()->description('An IANA time zone, such as "Europe/Copenhagen".')->required(),
                'time' => $schema->string()->description('HH:MM, 24-hour. Not for hourly.'),
                'interval' => $schema->integer()->enum(RoutineScheduleData::HOURLY_INTERVALS)->description('Hourly only: every 1, 2, 3, 4, 6, 8 or 12 hours, counted from midnight.'),
                'days' => $schema->array()->items($schema->integer()->min(1)->max(7))->description('Weekly only: ISO weekdays, 1 is Monday and 7 is Sunday.'),
                'day_of_month' => $schema->integer()->min(1)->max(31)->description('Monthly only.'),
            ])->description(self::SCHEDULE_NOTE),
            'scope' => $schema->string()->description('The id of one project, list or sprint it covers, from list_containers. Without one it reads the stack\'s shared projects and changes no tasks.'),
            'skills' => $schema->array()->items($schema->string())->description('Names of skills it should use: ones its agent already gets (list_skills), or kviqi\'s built-in routine skills (list_routine_templates).'),
            'permissions' => $schema->object(collect(RoutineAction::cases())
                ->mapWithKeys(fn (RoutineAction $action): array => [$action->value => $schema->string()->enum(array_column(RoutinePermission::cases(), 'value'))])
                ->all())->description(self::PERMISSIONS_NOTE),
            'delivery' => $schema->object([
                'kind' => $schema->string()->enum(array_column(RoutineDeliveryKind::cases(), 'value'))->required(),
                'conversation' => $schema->string()->description('For "channel": the id of a chat or channel the owner is in, from list_conversations.'),
                'task' => $schema->string()->description('For "task": the id of a task the owner can see, in the scope when there is one.'),
                'addresses' => $schema->array()->items($schema->string())->description('For "email": 1 to 20 email addresses.'),
            ])->description('Where its answer goes: {"kind": "inbox"} (the owner\'s conversation with the agent, the default), {"kind": "channel", "conversation": "<id>"}, {"kind": "task", "task": "<id>"} as a comment, or {"kind": "email", "addresses": ["anna@example.com"]} (it is in the owner\'s inbox too). '.self::EMAIL_NOTE),
            'allowed_recipients' => $schema->array()->items($schema->string())->description('Optional: the only recipients the email action may write to, as addresses or whole domains such as "@supplier.dk". Leave out for anyone. Give [] to remove them.'),
        ];
    }
}

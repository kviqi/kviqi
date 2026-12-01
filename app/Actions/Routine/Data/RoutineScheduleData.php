<?php

namespace App\Actions\Routine\Data;

use App\Enums\RoutineFrequency;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a routine runs, always in a time zone. Not cron, on purpose:
 *
 * - `hourly`: every `interval` hours (1, 2, 3, 4, 6, 8 or 12), on the hour, counted from midnight.
 * - `daily`: every day at `time`.
 * - `weekly`: on `days` (ISO weekdays, 1 = Monday … 7 = Sunday, at least one) at `time`.
 * - `monthly`: on `day_of_month` (1–31; a shorter month uses its last day) at `time`.
 *
 * `time` is `HH:MM`, 24-hour, in `timezone` (an IANA name such as "Europe/Copenhagen").
 */
#[TypeScript]
class RoutineScheduleData extends Data
{
    public const string TIME_FORMAT = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /**
     * The hours an hourly routine may run every: those that divide a day, since it counts from
     * midnight, so the gap is the same across midnight.
     *
     * @var list<int>
     */
    public const array HOURLY_INTERVALS = [1, 2, 3, 4, 6, 8, 12];

    /**
     * @param  list<int>|null  $days
     */
    public function __construct(
        public readonly RoutineFrequency $frequency,
        public readonly string $timezone,
        public readonly ?string $time = null,
        public readonly ?int $interval = null,
        public readonly ?array $days = null,
        public readonly ?int $day_of_month = null,
    ) {}

    /**
     * Each frequency needs its own fields, so the rules follow the frequency given.
     *
     * @return array<string, mixed>
     */
    public static function rules(?ValidationContext $context = null): array
    {
        $payload = is_array($context?->payload) ? $context->payload : [];
        $frequency = RoutineFrequency::tryFrom((string) ($payload['frequency'] ?? ''));

        return [
            'frequency' => ['bail', 'required', Rule::enum(RoutineFrequency::class)],
            'timezone' => ['bail', 'required', 'string', 'timezone:all'],
            'time' => $frequency === RoutineFrequency::Hourly
                ? ['nullable', 'string', 'regex:'.self::TIME_FORMAT]
                : ['bail', 'required', 'string', 'regex:'.self::TIME_FORMAT],
            'interval' => $frequency === RoutineFrequency::Hourly
                ? ['bail', 'required', 'integer', Rule::in(self::HOURLY_INTERVALS)]
                : ['nullable', 'integer'],
            'days' => $frequency === RoutineFrequency::Weekly
                ? ['bail', 'required', 'array', 'list', 'min:1', 'max:7']
                : ['nullable', 'array'],
            'days.*' => ['integer', 'min:1', 'max:7', 'distinct'],
            'day_of_month' => $frequency === RoutineFrequency::Monthly
                ? ['bail', 'required', 'integer', 'min:1', 'max:31']
                : ['nullable', 'integer'],
        ];
    }

    /**
     * Plain-language messages, since an outside AI reads them.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'time.regex' => 'The time must be HH:MM in 24-hour time, such as 08:00.',
            'time.required' => 'Give the time it runs, as HH:MM, such as 08:00.',
            'interval.required' => 'An hourly routine needs an interval: every 1, 2, 3, 4, 6, 8 or 12 hours.',
            'interval.in' => 'An hourly routine runs every 1, 2, 3, 4, 6, 8 or 12 hours, counted from midnight.',
            'days.required' => 'A weekly routine needs at least one day: 1 is Monday and 7 is Sunday.',
            'day_of_month.required' => 'A monthly routine needs a day of the month, from 1 to 31.',
            'timezone.timezone' => 'The time zone must be an IANA name, such as Europe/Copenhagen.',
        ];
    }

    /**
     * Only the fields its frequency uses, as a routine stores them.
     *
     * @return array{frequency: string, timezone: string, time: string|null, interval: int|null, days: list<int>|null, day_of_month: int|null}
     */
    public function toStored(): array
    {
        $days = $this->days === null ? null : array_values(array_unique(array_map('intval', $this->days)));

        if ($days !== null) {
            sort($days);
        }

        return [
            'frequency' => $this->frequency->value,
            'timezone' => $this->timezone,
            'time' => $this->frequency === RoutineFrequency::Hourly ? null : $this->time,
            'interval' => $this->frequency === RoutineFrequency::Hourly ? $this->interval : null,
            'days' => $this->frequency === RoutineFrequency::Weekly ? $days : null,
            'day_of_month' => $this->frequency === RoutineFrequency::Monthly ? $this->day_of_month : null,
        ];
    }

    /**
     * A schedule as a routine stored it.
     *
     * @param  array<string, mixed>  $stored
     */
    public static function fromStored(array $stored): self
    {
        return new self(
            frequency: RoutineFrequency::from((string) $stored['frequency']),
            timezone: (string) $stored['timezone'],
            time: isset($stored['time']) ? (string) $stored['time'] : null,
            interval: isset($stored['interval']) ? (int) $stored['interval'] : null,
            days: isset($stored['days']) ? array_values(array_map('intval', (array) $stored['days'])) : null,
            day_of_month: isset($stored['day_of_month']) ? (int) $stored['day_of_month'] : null,
        );
    }
}

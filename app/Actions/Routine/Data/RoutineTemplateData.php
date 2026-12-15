<?php

namespace App\Actions\Routine\Data;

use App\Actions\Routine\Helpers\DescribeRoutineSchedule;
use App\Enums\RoutineDeliveryKind;
use App\Enums\RoutineFrequency;
use App\Enums\RoutineTemplate;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A routine to start from: it fills the name, instructions, skills, schedule, delivery kind and
 * default permissions. The schedule has no time zone: use the person's own. A routine made from
 * one needs a scope, the project it reports on or acts in.
 */
#[TypeScript]
class RoutineTemplateData extends Data
{
    /**
     * @param  list<string>  $skill_names
     * @param  list<int>  $days
     */
    public function __construct(
        public readonly RoutineTemplate $key,
        public readonly string $name,
        public readonly string $description,
        public readonly string $instructions,
        public readonly array $skill_names,
        public readonly RoutineFrequency $frequency,
        public readonly string $time,
        public readonly array $days,
        public readonly string $schedule_description,
        public readonly RoutineDeliveryKind $delivery_kind,
        public readonly RoutinePermissionsData $permissions,
    ) {}

    public static function fromTemplate(RoutineTemplate $template, DescribeRoutineSchedule $describe): self
    {
        $schedule = $template->schedule('UTC');

        return new self(
            key: $template,
            name: $template->label(),
            description: $template->description(),
            instructions: $template->instructions(),
            skill_names: [$template->skillName()],
            frequency: $schedule->frequency,
            time: (string) $schedule->time,
            days: $schedule->days ?? [],
            schedule_description: $describe->handle($schedule),
            delivery_kind: $template->deliveryKind(),
            permissions: $template->permissions(),
        );
    }
}

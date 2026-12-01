<?php

namespace App\Actions\Routine;

use App\Actions\Routine\Data\RoutineTemplateData;
use App\Actions\Routine\Helpers\DescribeRoutineSchedule;
use App\Enums\RoutineTemplate;
use Illuminate\Support\Collection;

class ListRoutineTemplates
{
    public function __construct(
        private readonly DescribeRoutineSchedule $describeRoutineSchedule,
    ) {}

    /**
     * The routines kviqi ships to start from, each with its built-in skill.
     *
     * @return Collection<int, RoutineTemplateData>
     */
    public function handle(): Collection
    {
        return collect(RoutineTemplate::cases())
            ->map(fn (RoutineTemplate $template): RoutineTemplateData => RoutineTemplateData::fromTemplate($template, $this->describeRoutineSchedule));
    }
}

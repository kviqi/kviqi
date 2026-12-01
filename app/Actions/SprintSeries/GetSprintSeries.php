<?php

namespace App\Actions\SprintSeries;

use App\Actions\SprintSeries\Data\SprintSeriesData;
use App\Models\SprintSeries;

class GetSprintSeries
{
    public function handle(SprintSeries $series): SprintSeriesData
    {
        return SprintSeriesData::fromModel($series);
    }
}

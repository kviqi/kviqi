<?php

namespace App\Actions\Container;

use App\Actions\StatusSet\Data\StatusData;
use App\Models\Container;
use Spatie\LaravelData\DataCollection;

class ListContainerStatuses
{
    /**
     * The statuses of the container's status set, in board order.
     *
     * @return DataCollection<int, StatusData>
     */
    public function handle(Container $container): DataCollection
    {
        $container->loadMissing('statusSet.statuses');

        return StatusData::collect($container->statusSet->statuses, DataCollection::class);
    }
}

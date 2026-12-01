<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerSavedViewData;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Actions\Container\Helpers\AssertSavedViewTeamsBelongToStack;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;
use App\Models\ContainerSavedView;

class UpdateContainerSavedView
{
    public function __construct(
        private readonly AssertSavedViewTeamsBelongToStack $assertTeams,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Rename a saved view or change its layout and filters.
     */
    public function handle(Container $container, ContainerSavedView $view, SaveContainerViewData $data): ContainerSavedViewData
    {
        $this->assertTeams->handle($container, $data->filters);

        $view->update([
            'name' => $data->name,
            'layout' => $data->layout,
            'filters' => $data->filters->toArray(),
        ]);

        $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container', $container->public_id);

        return ContainerSavedViewData::fromModel($view);
    }
}

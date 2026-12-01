<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ContainerSavedViewData;
use App\Actions\Container\Data\SaveContainerViewData;
use App\Actions\Container\Helpers\AssertSavedViewTeamsBelongToStack;
use App\Actions\Container\Helpers\GenerateContainerSavedViewPublicId;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;
use App\Models\ContainerSavedView;
use App\Models\User;

class CreateContainerSavedView
{
    public function __construct(
        private readonly GenerateContainerSavedViewPublicId $generatePublicId,
        private readonly AssertSavedViewTeamsBelongToStack $assertTeams,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Add a shared saved view to a container.
     */
    public function handle(User $user, Container $container, SaveContainerViewData $data): ContainerSavedViewData
    {
        $this->assertTeams->handle($container, $data->filters);

        $nextSortOrder = ((int) $container->savedViews()->max('sort_order')) + 1;

        $view = ContainerSavedView::query()->create([
            'public_id' => $this->generatePublicId->handle(),
            'container_id' => $container->id,
            'name' => $data->name,
            'layout' => $data->layout,
            'filters' => $data->filters->toArray(),
            'sort_order' => $nextSortOrder,
            'created_by_user_id' => $user->id,
        ]);

        $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container', $container->public_id);

        return ContainerSavedViewData::fromModel($view);
    }
}

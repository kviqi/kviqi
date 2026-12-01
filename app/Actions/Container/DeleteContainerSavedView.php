<?php

namespace App\Actions\Container;

use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;
use App\Models\ContainerSavedView;

class DeleteContainerSavedView
{
    public function __construct(
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Remove a shared saved view from a container.
     */
    public function handle(Container $container, ContainerSavedView $view): void
    {
        $view->delete();

        $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container', $container->public_id);
    }
}

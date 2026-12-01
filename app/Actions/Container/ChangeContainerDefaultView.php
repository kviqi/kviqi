<?php

namespace App\Actions\Container;

use App\Actions\Container\Data\ChangeContainerDefaultViewData;
use App\Actions\Container\Data\ContainerData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Container;

class ChangeContainerDefaultView
{
    public function __construct(
        private readonly GetContainer $getContainer,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Set the view (list or board) that opens by default for everyone in this container.
     */
    public function handle(Container $container, ChangeContainerDefaultViewData $data): ContainerData
    {
        $container->update(['default_view' => $data->default_view]);

        $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container', $container->public_id);

        return $this->getContainer->handle($container);
    }
}

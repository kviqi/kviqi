<?php

namespace App\Actions\Stack\Helpers;

use App\Actions\Container\Helpers\GenerateContainerPublicId;
use App\Enums\ContainerType;
use App\Enums\StatusType;
use App\Models\Container;
use App\Models\Stack;
use App\Models\StatusSet;
use App\Models\User;

class CreateStackDefaults
{
    public function __construct(
        private readonly GenerateStackPublicId $generateStackPublicId,
        private readonly GenerateContainerPublicId $generateContainerPublicId,
    ) {}

    /**
     * @return array{stack: Stack, status_set: StatusSet, container: Container}
     */
    public function handle(string $stackName, User $owner, bool $attachOwnerToContainer = true): array
    {
        $stack = Stack::create([
            'name' => $stackName,
            'public_id' => $this->generateStackPublicId->handle(),
        ]);

        $statusSet = StatusSet::create([
            'stack_id' => $stack->id,
            'name' => 'Default',
            'key' => 'default',
        ]);

        $statusSet->statuses()->createMany([
            ['key' => 'todo', 'name' => 'Todo', 'type' => StatusType::Open->value, 'sort_order' => 0, 'color' => '#6B7280'],
            ['key' => 'in-progress', 'name' => 'In Progress', 'type' => StatusType::Active->value, 'sort_order' => 1, 'color' => '#3B82F6'],
            ['key' => 'done', 'name' => 'Done', 'type' => StatusType::Done->value, 'sort_order' => 2, 'color' => '#22C55E'],
        ]);

        $container = Container::create([
            'stack_id' => $stack->id,
            'public_id' => $this->generateContainerPublicId->handle(),
            'type' => ContainerType::List->value,
            'name' => 'Backlog',
            'description' => 'Default backlog container for unscheduled tasks.',
            'status_set_id' => $statusSet->id,
        ]);

        if ($attachOwnerToContainer) {
            $container->users()->attach($owner->id);
        }

        return [
            'stack' => $stack,
            'status_set' => $statusSet,
            'container' => $container,
        ];
    }
}

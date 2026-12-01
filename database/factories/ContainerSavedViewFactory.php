<?php

namespace Database\Factories;

use App\Actions\Container\Helpers\GenerateContainerSavedViewPublicId;
use App\Enums\ContainerView;
use App\Models\Container;
use App\Models\ContainerSavedView;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContainerSavedView>
 */
class ContainerSavedViewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'layout' => ContainerView::List,
            'filters' => [
                'types' => [],
                'team_keys' => [],
                'priorities' => [],
                'assignee_emails' => [],
            ],
            'sort_order' => 0,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ContainerSavedView $view): void {
            if ($view->container_id === null) {
                $view->container_id = Container::factory()->create()->id;
            }

            if ($view->public_id === null) {
                $view->public_id = app(GenerateContainerSavedViewPublicId::class)->handle();
            }
        });
    }
}

<?php

namespace App\Actions\Greptile;

use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Actions\Greptile\Data\SetGreptileMinimumScoreData;
use App\Actions\Realtime\BroadcastStackChange;
use App\Models\Stack;
use App\Models\User;

class SetGreptileMinimumScore
{
    public function __construct(
        private readonly GetGreptileSettings $getGreptileSettings,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Set the lowest Greptile score that approves a pull request in the admin's stack. Reviews
     * that finish from now on follow it; it stays when the stack's Greptile key is removed.
     *
     * @param  User  $admin  a stack admin, as the `manage-stack-github` gate checked them
     */
    public function handle(User $admin, SetGreptileMinimumScoreData $data): GreptileSettingsData
    {
        Stack::query()->whereKey($admin->stack_id)->update(['greptile_minimum_score' => $data->minimum_score]);

        $this->broadcastStackChange->forUser($admin, 'greptile_settings');

        return $this->getGreptileSettings->handle($admin);
    }
}

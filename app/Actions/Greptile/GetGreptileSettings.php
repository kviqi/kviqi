<?php

namespace App\Actions\Greptile;

use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Models\StackGreptileSetting;
use App\Models\User;

class GetGreptileSettings
{
    /**
     * Return whether the stack has a Greptile API key.
     */
    public function handle(User $user): GreptileSettingsData
    {
        return GreptileSettingsData::fromModel(
            StackGreptileSetting::query()->where('stack_id', $user->stack_id)->first(),
        );
    }
}

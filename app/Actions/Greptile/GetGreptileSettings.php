<?php

namespace App\Actions\Greptile;

use App\Actions\Greptile\Data\GreptileSettingsData;
use App\Actions\Greptile\Helpers\GreptileMinimumScore;
use App\Models\StackGreptileSetting;
use App\Models\User;

class GetGreptileSettings
{
    public function __construct(private readonly GreptileMinimumScore $greptileMinimumScore) {}

    /**
     * Return whether the stack has a Greptile API key, and the score its reviews approve from.
     */
    public function handle(User $user): GreptileSettingsData
    {
        return GreptileSettingsData::fromModel(
            StackGreptileSetting::query()->where('stack_id', $user->stack_id)->first(),
            $this->greptileMinimumScore->forStack($user->stack_id),
        );
    }
}

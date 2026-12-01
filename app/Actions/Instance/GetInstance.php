<?php

namespace App\Actions\Instance;

use App\Actions\AgentRuntime\SyncRuntime;
use App\Actions\Instance\Data\InstanceData;

class GetInstance
{
    /**
     * The `/api/v1` contract version. Raise it only for a breaking change.
     */
    public const int API_VERSION = 1;

    /**
     * The oldest desktop app this server still works with.
     */
    public const string MIN_DESKTOP_VERSION = '0.1.0';

    /**
     * What a daemon or desktop shell needs to know about this server when connecting.
     */
    public function handle(): InstanceData
    {
        return new InstanceData(
            name: (string) config('app.name'),
            protocol_version: SyncRuntime::PROTOCOL_VERSION,
            api_version: self::API_VERSION,
            min_desktop_version: self::MIN_DESKTOP_VERSION,
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Actions\Instance\Data\InstanceData;
use App\Actions\Instance\GetInstance;
use App\Http\Controllers\Controller;

class InstanceController extends Controller
{
    public function __construct(
        private readonly GetInstance $getInstance,
    ) {}

    /** Return public information about this server. */
    public function show(): InstanceData
    {
        return $this->getInstance->handle();
    }
}

<?php

namespace App\Actions\Export;

use App\Actions\Export\Data\ExportData;
use App\Actions\Export\Helpers\QueueExport;
use App\Enums\ExportScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StartStackExport
{
    public function __construct(
        private readonly QueueExport $queueExport,
    ) {}

    /**
     * Start exporting everything in the actor's stack. Stack admins only.
     *
     * @throws AuthorizationException when the actor isn't a stack admin
     * @throws ValidationException when a stack export is already running
     */
    public function handle(User $actor): ExportData
    {
        Gate::forUser($actor)->authorize('export-stack');

        return $this->queueExport->handle($actor, ExportScope::Stack);
    }
}

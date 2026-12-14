<?php

namespace App\Actions\Export;

use App\Actions\Export\Data\ExportData;
use App\Actions\Export\Helpers\QueueExport;
use App\Enums\ExportScope;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class StartPersonalExport
{
    public function __construct(
        private readonly QueueExport $queueExport,
    ) {}

    /**
     * Start exporting the actor's own data: their profile and what they wrote, own or uploaded.
     *
     * @throws ValidationException when they have no stack, or their export is already running
     */
    public function handle(User $actor): ExportData
    {
        if (! $actor->hasStack()) {
            throw ValidationException::withMessages(['export' => ['Join a stack before exporting your data.']]);
        }

        return $this->queueExport->handle($actor, ExportScope::Person);
    }
}

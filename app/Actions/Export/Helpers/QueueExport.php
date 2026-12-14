<?php

namespace App\Actions\Export\Helpers;

use App\Actions\Export\Data\ExportData;
use App\Actions\Export\PurgeExpiredExports;
use App\Actions\Shared\Helpers\GeneratePublicId;
use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Jobs\BuildExportJob;
use App\Models\StackExport;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Records a new export and queues `BuildExportJob` for it. Only one export of a scope runs at a
 * time: one stack export per stack, one personal export per person. A stuck one is marked
 * failed first (`FailStuckExports`), so it never blocks the next one. Starting one
 * also purges the stack's expired exports, since the scheduler is optional.
 */
class QueueExport
{
    public function __construct(
        private readonly GeneratePublicId $generatePublicId,
        private readonly PurgeExpiredExports $purgeExpiredExports,
        private readonly ExportLinks $exportLinks,
        private readonly FailStuckExports $failStuckExports,
    ) {}

    /**
     * @throws ValidationException when one is already running
     */
    public function handle(User $actor, ExportScope $scope): ExportData
    {
        $stackId = (int) $actor->stack_id;
        $this->purgeExpiredExports->handle($stackId);

        $lockKey = 'exports:start:'.$stackId.':'.$scope->value.($scope === ExportScope::Person ? ':'.$actor->id : '');

        // The check for a running export and the new row happen under one lock, so two requests
        // at once can't both start one.
        try {
            $export = Cache::lock($lockKey, 30)->block(5, fn (): StackExport => $this->create($actor, $scope, $stackId));
        } catch (LockTimeoutException) {
            throw $this->alreadyRunning();
        }

        BuildExportJob::dispatch($export->id);

        return $this->exportLinks->data($export->setRelation('user', $actor), $actor);
    }

    /**
     * @throws ValidationException when one is already running
     */
    private function create(User $actor, ExportScope $scope, int $stackId): StackExport
    {
        $running = StackExport::query()
            ->withoutGlobalScope('stack')
            ->where('stack_id', $stackId)
            ->where('scope', $scope)
            ->whereIn('status', [ExportStatus::Queued, ExportStatus::Building])
            ->when($scope === ExportScope::Person, fn ($query) => $query->where('user_id', $actor->id));

        $this->failStuckExports->handle($running);

        if ($running->exists()) {
            throw $this->alreadyRunning();
        }

        return StackExport::query()->create([
            'public_id' => $this->generatePublicId->unique(length: 10, modelClass: StackExport::class),
            'stack_id' => $stackId,
            'user_id' => $actor->id,
            'scope' => $scope,
            'status' => ExportStatus::Queued,
        ]);
    }

    private function alreadyRunning(): ValidationException
    {
        return ValidationException::withMessages([
            'export' => ['An export is already being built. You get an email when it is ready.'],
        ]);
    }
}

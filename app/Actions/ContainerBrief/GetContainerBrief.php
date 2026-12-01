<?php

namespace App\Actions\ContainerBrief;

use App\Actions\ContainerBrief\Data\ContainerBriefData;
use App\Actions\ContainerBrief\Data\ContainerBriefStateData;
use App\Enums\ContainerBriefStatus;
use App\Jobs\GenerateContainerBriefJob;
use App\Models\Container;
use App\Models\ContainerBrief;
use App\Models\StackAiSetting;
use App\Models\User;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\DataCollection;

class GetContainerBrief
{
    public const int QUEUED_GRACE_SECONDS = 15;

    public const int PROCESSING_GRACE_SECONDS = 150;

    public const int HISTORY_LIMIT = 30;

    /**
     * Return the latest status brief for a container.
     */
    public function handle(User $user, Container $container): ContainerBriefStateData
    {
        $this->failStuck($container);

        $settings = StackAiSetting::query()
            ->where('stack_id', $container->stack_id)
            ->first();

        $pending = ContainerBrief::query()
            ->with('user')
            ->where('container_id', $container->id)
            ->whereIn('status', [ContainerBriefStatus::Queued, ContainerBriefStatus::Processing])
            ->latest('id')
            ->first();

        $latest = ContainerBrief::query()
            ->with('user')
            ->where('container_id', $container->id)
            ->whereIn('status', [ContainerBriefStatus::Completed, ContainerBriefStatus::Failed])
            ->latest('id')
            ->first();

        return new ContainerBriefStateData(
            can_run: $user->hasStack()
                && $container->stack_id === $user->stack_id
                && (bool) $settings?->isReady(),
            pending: $pending !== null ? ContainerBriefData::fromModel($pending) : null,
            latest: $latest !== null ? ContainerBriefData::fromModel($latest) : null,
            history: $this->history($container),
        );
    }

    /**
     * @return DataCollection<int, ContainerBriefData>
     */
    private function history(Container $container): DataCollection
    {
        $briefs = ContainerBrief::query()
            ->with('user')
            ->where('container_id', $container->id)
            ->whereIn('status', [ContainerBriefStatus::Completed, ContainerBriefStatus::Failed])
            ->latest('id')
            ->limit(self::HISTORY_LIMIT)
            ->get()
            ->map(fn (ContainerBrief $brief): ContainerBriefData => ContainerBriefData::fromModel($brief));

        return ContainerBriefData::collect($briefs, DataCollection::class);
    }

    private function failStuck(Container $container): void
    {
        $briefs = ContainerBrief::query()
            ->where('container_id', $container->id)
            ->whereIn('status', [ContainerBriefStatus::Queued, ContainerBriefStatus::Processing])
            ->get();

        foreach ($briefs as $brief) {
            $stuckQueued = $brief->status === ContainerBriefStatus::Queued
                && $brief->created_at->lte(now()->subSeconds(self::QUEUED_GRACE_SECONDS));
            $stuckProcessing = $brief->status === ContainerBriefStatus::Processing
                && $brief->updated_at->lte(now()->subSeconds(self::PROCESSING_GRACE_SECONDS));

            if (! $stuckQueued && ! $stuckProcessing) {
                continue;
            }

            $brief->update([
                'status' => ContainerBriefStatus::Failed,
                'error_message' => $stuckQueued
                    ? 'Status brief never started. No queue worker is processing AI jobs.'
                    : 'Status brief timed out before it could finish.',
            ]);

            $this->forgetQueuedJob($brief);
        }
    }

    private function forgetQueuedJob(ContainerBrief $brief): void
    {
        $jobs = DB::table('jobs')->where('queue', 'ai')->get(['id', 'payload']);

        foreach ($jobs as $job) {
            $payload = json_decode((string) $job->payload, true);
            $command = is_array($payload) ? ($payload['data']['command'] ?? '') : '';

            if (! is_string($command) || ! str_contains($command, 'containerBriefId";i:'.$brief->id.';')) {
                continue;
            }

            DB::table('jobs')->where('id', $job->id)->delete();
        }

        (new UniqueLock(Cache::store()))->release(
            new GenerateContainerBriefJob($brief->id, $brief->container_id),
        );
    }
}

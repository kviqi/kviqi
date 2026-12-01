<?php

namespace App\Actions\ContainerBrief;

use App\Actions\ContainerBrief\Data\ContainerBriefData;
use App\Actions\ContainerBrief\Helpers\CollectContainerBriefSnapshot;
use App\Actions\ContainerBrief\Helpers\GenerateContainerBriefPublicId;
use App\Actions\Realtime\BroadcastStackChange;
use App\Enums\ContainerBriefStatus;
use App\Jobs\GenerateContainerBriefJob;
use App\Models\Container;
use App\Models\ContainerBrief;
use App\Models\StackAiSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RunContainerBrief
{
    public function __construct(
        private readonly GenerateContainerBriefPublicId $generateContainerBriefPublicId,
        private readonly CollectContainerBriefSnapshot $collectContainerBriefSnapshot,
        private readonly BroadcastStackChange $broadcastStackChange,
    ) {}

    /**
     * Queue a status brief for every task in the container.
     *
     * @throws ValidationException
     */
    public function handle(User $user, Container $container): ContainerBriefData
    {
        if (! $user->hasStack() || $container->stack_id !== $user->stack_id) {
            throw ValidationException::withMessages([
                'container' => ['You cannot run a status brief for this container.'],
            ]);
        }

        $settings = StackAiSetting::query()
            ->where('stack_id', $user->stack_id)
            ->first();

        if ($settings === null || ! $settings->isReady()) {
            throw ValidationException::withMessages([
                'brief' => ['Standup AI is not enabled for this workspace.'],
            ]);
        }

        $pending = ContainerBrief::query()
            ->where('container_id', $container->id)
            ->whereIn('status', [ContainerBriefStatus::Queued, ContainerBriefStatus::Processing])
            ->exists();

        if ($pending) {
            throw ValidationException::withMessages([
                'brief' => ['A status brief is already running.'],
            ]);
        }

        $hasTasks = $this->collectContainerBriefSnapshot->hasTasks($container);

        return DB::transaction(function () use ($user, $container, $hasTasks): ContainerBriefData {
            $brief = ContainerBrief::query()->create([
                'public_id' => $this->generateContainerBriefPublicId->handle(),
                'stack_id' => $container->stack_id,
                'container_id' => $container->id,
                'user_id' => $user->id,
                'status' => ContainerBriefStatus::Queued,
                'job_id' => (string) Str::uuid(),
            ]);

            if (! $hasTasks) {
                $brief->update([
                    'status' => ContainerBriefStatus::Completed,
                    'ran_at' => now(),
                    'summary' => ContainerBriefData::emptySummary(),
                ]);

                $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container_brief', $brief->public_id);

                return ContainerBriefData::fromModel($brief->refresh());
            }

            GenerateContainerBriefJob::dispatch($brief->id, $container->id)
                ->onQueue('ai')
                ->afterCommit();

            $this->broadcastStackChange->forStackId((int) $container->stack_id, 'container_brief', $brief->public_id);

            return ContainerBriefData::fromModel($brief);
        });
    }
}

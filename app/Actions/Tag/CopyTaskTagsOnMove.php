<?php

namespace App\Actions\Tag;

use App\Models\Container;
use App\Models\Tag;
use App\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CopyTaskTagsOnMove
{
    public function handle(Task $task, Container $source, Container $target): void
    {
        if ($source->id === $target->id) {
            return;
        }

        if ($source->stack_id !== $target->stack_id) {
            throw ValidationException::withMessages(['container_public_id' => ['Tasks cannot be moved between stacks.']]);
        }

        DB::transaction(function () use ($task, $source, $target): void {
            $this->copyLocalTags($task, $source, $target);
        });
    }

    private function copyLocalTags(Task $task, Container $source, Container $target): void
    {
        $sourceTags = $task->tags()->where('container_id', $source->id)->get();

        foreach ($sourceTags as $sourceTag) {
            $targetTag = Tag::query()
                ->where('stack_id', $target->stack_id)
                ->where('scope_key', 'global')
                ->where('normalized_name', $sourceTag->normalized_name)
                ->first();

            $targetTag ??= Tag::query()->firstOrCreate(
                [
                    'stack_id' => $target->stack_id,
                    'scope_key' => 'container:'.$target->id,
                    'normalized_name' => $sourceTag->normalized_name,
                ],
                [
                    'public_id' => Str::upper(Str::random(10)),
                    'container_id' => $target->id,
                    'name' => $sourceTag->name,
                    'color' => $sourceTag->color,
                ],
            );

            $task->tags()->syncWithoutDetaching([$targetTag->id]);
        }

        if (! $task->secondaryPlacements()->where('container_id', $source->id)->exists()) {
            $task->tags()->detach($sourceTags->modelKeys());
        }
    }
}

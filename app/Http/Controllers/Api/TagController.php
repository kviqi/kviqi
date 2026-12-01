<?php

namespace App\Http\Controllers\Api;

use App\Actions\Tag\CreateTag;
use App\Actions\Tag\Data\CreateTagData;
use App\Actions\Tag\Data\SyncTaskTagsData;
use App\Actions\Tag\Data\TagData;
use App\Actions\Tag\Data\UpdateTagData;
use App\Actions\Tag\ListTags;
use App\Actions\Tag\PromoteTag;
use App\Actions\Tag\SyncTaskTags;
use App\Actions\Tag\UpdateTag;
use App\Actions\Task\Data\TaskData;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\Tag;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\LaravelData\DataCollection;

class TagController extends Controller
{
    public function __construct(
        private readonly ListTags $listTags,
        private readonly CreateTag $createTag,
        private readonly UpdateTag $updateTag,
        private readonly PromoteTag $promoteTag,
        private readonly SyncTaskTags $syncTaskTags,
    ) {}

    /** @return DataCollection<int, TagData> */
    public function index(Container $container, Request $request): DataCollection
    {
        Gate::authorize('view', $container);

        return $this->listTags->handle($container, $request->user());
    }

    public function store(CreateTagData $data, Container $container, Request $request): TagData
    {
        Gate::authorize('view', $container);

        return $this->createTag->handle($container, $data, $request->user());
    }

    public function update(UpdateTagData $data, Tag $tag, Request $request): TagData
    {
        Gate::authorize('update', $tag);

        return $this->updateTag->handle($tag, $data, $request->user());
    }

    public function promote(Tag $tag, Request $request): TagData
    {
        Gate::authorize('promote', $tag);

        return $this->promoteTag->handle($tag, $request->user());
    }

    public function syncTask(SyncTaskTagsData $data, Task $task, Request $request): TaskData
    {
        Gate::authorize('update', $task);

        return $this->syncTaskTags->handle($task, $data, $request->user());
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Actions\ProjectFile\AttachProjectFile;
use App\Actions\ProjectFile\Data\AttachProjectFileData;
use App\Actions\ProjectFile\Data\ListProjectFilesData;
use App\Actions\ProjectFile\Data\ProjectFileData;
use App\Actions\ProjectFile\Data\ProjectFileDetailData;
use App\Actions\ProjectFile\Data\ProjectFileLinkData;
use App\Actions\ProjectFile\Data\ProjectFileSearchHitData;
use App\Actions\ProjectFile\Data\ProjectFileTextData;
use App\Actions\ProjectFile\Data\ReadProjectFileData;
use App\Actions\ProjectFile\Data\RenameProjectFileData;
use App\Actions\ProjectFile\Data\SearchProjectFilesData;
use App\Actions\ProjectFile\Data\UploadProjectFileData;
use App\Actions\ProjectFile\Data\UploadProjectFileVersionData;
use App\Actions\ProjectFile\DeleteProjectFile;
use App\Actions\ProjectFile\DownloadProjectFile;
use App\Actions\ProjectFile\GetProjectFile;
use App\Actions\ProjectFile\ListProjectFiles;
use App\Actions\ProjectFile\ReadProjectFile;
use App\Actions\ProjectFile\RenameProjectFile;
use App\Actions\ProjectFile\ReReadProjectFile;
use App\Actions\ProjectFile\SearchProjectFiles;
use App\Actions\ProjectFile\UploadProjectFile;
use App\Actions\ProjectFile\UploadProjectFileVersion;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ProjectFile;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class ProjectFileController extends Controller
{
    public function __construct(
        private readonly ListProjectFiles $listProjectFiles,
        private readonly GetProjectFile $getProjectFile,
    ) {}

    /**
     * @return Collection<int, ProjectFileData>
     */
    public function index(ListProjectFilesData $data, Container $container, Request $request): Collection
    {
        Gate::authorize('view', $container);

        return $this->listProjectFiles->handle($container, $request->user(), $data);
    }

    /**
     * @return Collection<int, ProjectFileSearchHitData>
     */
    public function search(SearchProjectFilesData $data, Request $request, SearchProjectFiles $searchProjectFiles): Collection
    {
        return $searchProjectFiles->forViewer($request->user(), $data->query, $data->container_public_id);
    }

    public function store(UploadProjectFileData $data, Container $container, Request $request, UploadProjectFile $uploadProjectFile): ProjectFileData
    {
        Gate::authorize('view', $container);

        return $this->getProjectFile->file($uploadProjectFile->handle($request->user(), $container, $data->file), $request->user());
    }

    /**
     * @return Collection<int, ProjectFileData>
     */
    public function taskIndex(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        return $this->listProjectFiles->forTask($task, $request->user());
    }

    public function storeOnTask(UploadProjectFileData $data, Task $task, Request $request, UploadProjectFile $uploadProjectFile): ProjectFileData
    {
        Gate::authorize('view', $task);

        return $this->getProjectFile->file($uploadProjectFile->handle($request->user(), $task, $data->file, commentPublicId: $data->comment_public_id), $request->user());
    }

    public function show(ProjectFile $file, Request $request): ProjectFileDetailData
    {
        Gate::authorize('view', $file);

        return $this->getProjectFile->handle($file, $request->user());
    }

    public function text(ReadProjectFileData $data, ProjectFile $file, ReadProjectFile $readProjectFile): ProjectFileTextData
    {
        Gate::authorize('view', $file);

        return $readProjectFile->handle($file, $data);
    }

    public function storeVersion(UploadProjectFileVersionData $data, ProjectFile $file, Request $request, UploadProjectFileVersion $uploadProjectFileVersion): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($uploadProjectFileVersion->handle($request->user(), $file, $data->file), $request->user());
    }

    public function reread(ProjectFile $file, Request $request, ReReadProjectFile $reReadProjectFile): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($reReadProjectFile->handle($file), $request->user());
    }

    public function update(RenameProjectFileData $data, ProjectFile $file, Request $request, RenameProjectFile $renameProjectFile): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($renameProjectFile->handle($file, $data), $request->user());
    }

    public function attach(AttachProjectFileData $data, ProjectFile $file, Request $request, AttachProjectFile $attachProjectFile): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($attachProjectFile->handle($request->user(), $file, $data), $request->user());
    }

    public function destroy(ProjectFile $file, DeleteProjectFile $deleteProjectFile): Response
    {
        Gate::authorize('delete', $file);

        $deleteProjectFile->handle($file);

        return response()->noContent();
    }

    /** A short-lived link to the current version, or `?version=` another. */
    public function download(ProjectFile $file, Request $request, DownloadProjectFile $downloadProjectFile): ProjectFileLinkData
    {
        Gate::authorize('view', $file);

        return $downloadProjectFile->link($file, $request->integer('version') ?: null);
    }
}

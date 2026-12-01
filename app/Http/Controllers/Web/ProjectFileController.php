<?php

namespace App\Http\Controllers\Web;

use App\Actions\Container\GetContainer;
use App\Actions\ProjectFile\AttachProjectFile;
use App\Actions\ProjectFile\Data\AttachProjectFileData;
use App\Actions\ProjectFile\Data\ListProjectFilesData;
use App\Actions\ProjectFile\Data\ProjectFileData;
use App\Actions\ProjectFile\Data\ProjectFileDetailData;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProjectFileController extends Controller
{
    public function __construct(
        private readonly ListProjectFiles $listProjectFiles,
        private readonly GetProjectFile $getProjectFile,
        private readonly DownloadProjectFile $downloadProjectFile,
    ) {}

    /** Render a project's files, by part of their name or only those added on tasks. */
    public function index(ListProjectFilesData $data, Container $container, Request $request, GetContainer $getContainer): Response
    {
        Gate::authorize('view', $container);

        return Inertia::render('containers/files', [
            'container' => fn () => $getContainer->handle($container),
            'files' => fn () => $this->listProjectFiles->handle($container, $request->user(), $data),
            'filters' => $data,
            'max_size_mb' => (int) config('files.max_size_mb'),
        ]);
    }

    /**
     * Search the text of a project's files, or with no project, of every project the person can see.
     *
     * @return Collection<int, ProjectFileSearchHitData>
     */
    public function search(SearchProjectFilesData $data, Request $request, SearchProjectFiles $searchProjectFiles): Collection
    {
        return $searchProjectFiles->forViewer($request->user(), $data->query, $data->container_public_id);
    }

    /** Add a file to a project, and return it. Anyone who can see the project may. */
    public function store(UploadProjectFileData $data, Container $container, Request $request, UploadProjectFile $uploadProjectFile): ProjectFileData
    {
        Gate::authorize('view', $container);

        return $this->getProjectFile->file($uploadProjectFile->handle($request->user(), $container, $data->file), $request->user());
    }

    /**
     * The files added on a task and its comments, for the task sheet.
     *
     * @return Collection<int, ProjectFileData>
     */
    public function taskIndex(Task $task, Request $request): Collection
    {
        Gate::authorize('view', $task);

        return $this->listProjectFiles->forTask($task, $request->user());
    }

    /** Add a file on a task, or one of its comments; it goes into the task's project. */
    public function storeOnTask(UploadProjectFileData $data, Task $task, Request $request, UploadProjectFile $uploadProjectFile): ProjectFileData
    {
        Gate::authorize('view', $task);

        return $this->getProjectFile->file($uploadProjectFile->handle($request->user(), $task, $data->file, commentPublicId: $data->comment_public_id), $request->user());
    }

    /** A file with its versions, for its sheet. */
    public function show(ProjectFile $file, Request $request): ProjectFileDetailData
    {
        Gate::authorize('view', $file);

        return $this->getProjectFile->handle($file, $request->user());
    }

    /** Some of a file's text, for its preview. */
    public function text(ReadProjectFileData $data, ProjectFile $file, ReadProjectFile $readProjectFile): ProjectFileTextData
    {
        Gate::authorize('view', $file);

        return $readProjectFile->handle($file, $data);
    }

    /** Add a new version of a file, and return the file. */
    public function storeVersion(UploadProjectFileVersionData $data, ProjectFile $file, Request $request, UploadProjectFileVersion $uploadProjectFileVersion): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($uploadProjectFileVersion->handle($request->user(), $file, $data->file), $request->user());
    }

    /** Read a file again, such as one kviqi couldn't read before the workspace had AI settings. */
    public function reread(ProjectFile $file, ReReadProjectFile $reReadProjectFile): RedirectResponse
    {
        Gate::authorize('update', $file);

        $reReadProjectFile->handle($file);

        return redirect()->back();
    }

    public function update(RenameProjectFileData $data, ProjectFile $file, RenameProjectFile $renameProjectFile): RedirectResponse
    {
        Gate::authorize('update', $file);

        $renameProjectFile->handle($file, $data);

        return redirect()->back();
    }

    /** Show a file on a task in its project and maybe a comment, or take it off its task, and return it. */
    public function attach(AttachProjectFileData $data, ProjectFile $file, Request $request, AttachProjectFile $attachProjectFile): ProjectFileData
    {
        Gate::authorize('update', $file);

        return $this->getProjectFile->file($attachProjectFile->handle($request->user(), $file, $data), $request->user());
    }

    public function destroy(ProjectFile $file, DeleteProjectFile $deleteProjectFile): RedirectResponse
    {
        Gate::authorize('delete', $file);

        $deleteProjectFile->handle($file);

        return redirect()->back();
    }

    /**
     * Download the current version, or `?version=` another. `?inline=1` shows a PDF or an image
     * in the browser instead (`ProjectFileData::$preview_url`).
     */
    public function download(ProjectFile $file, Request $request): HttpResponse
    {
        Gate::authorize('view', $file);

        return $this->downloadProjectFile->response($file, $request->integer('version') ?: null, $request->boolean('inline'));
    }

    /**
     * A download from a short-lived signed link, which the API and the personal MCP hand out
     * (`DownloadProjectFile::link()`): the signature is the permission, so no sign-in is needed.
     */
    public function signedDownload(string $file, Request $request): HttpResponse
    {
        $projectFile = ProjectFile::query()->withoutGlobalScope('stack')->where('public_id', $file)->firstOrFail();

        return $this->downloadProjectFile->response($projectFile, $request->integer('version') ?: null);
    }
}

<?php

namespace App\Http\Controllers\Web;

use App\Actions\Container\GetContainer;
use App\Actions\ProjectNote\CreateProjectNote;
use App\Actions\ProjectNote\Data\CreateProjectNoteData;
use App\Actions\ProjectNote\Data\PinProjectNoteData;
use App\Actions\ProjectNote\Data\UpdateProjectNoteData;
use App\Actions\ProjectNote\DeleteProjectNote;
use App\Actions\ProjectNote\ListProjectNotes;
use App\Actions\ProjectNote\PinProjectNote;
use App\Actions\ProjectNote\ToggleProjectNoteReaction;
use App\Actions\ProjectNote\UpdateProjectNote;
use App\Actions\Shared\Data\ToggleReactionData;
use App\Enums\ContainerType;
use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ProjectNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectNoteController extends Controller
{
    /** How many of the latest notes the board shows at first, and adds each time. */
    private const int NOTES_PER_PAGE = 30;

    private const int MAX_LATEST_NOTES = 1000;

    /** Render a project's notice board. Sprints and lists have none, so they open on their tasks. */
    public function index(Container $container, Request $request, GetContainer $getContainer, ListProjectNotes $listProjectNotes): Response|RedirectResponse
    {
        Gate::authorize('view', $container);

        if ($container->type !== ContainerType::Project) {
            return redirect()->route('containers.show', $container);
        }

        // "Show older notes" asks for more of the latest, a page at a time.
        $latest = min(max((int) $request->query('latest', self::NOTES_PER_PAGE), self::NOTES_PER_PAGE), self::MAX_LATEST_NOTES);

        return Inertia::render('containers/notes', [
            'container' => fn () => $getContainer->handle($container),
            'board' => fn () => $listProjectNotes->board($container, $request->user(), $latest),
            'notes_per_page' => self::NOTES_PER_PAGE,
        ]);
    }

    /** Post a note. Anyone who can see the project may. */
    public function store(CreateProjectNoteData $data, Container $container, Request $request, CreateProjectNote $createProjectNote): RedirectResponse
    {
        Gate::authorize('view', $container);

        $createProjectNote->handle($request->user(), $container, $data);

        return redirect()->back();
    }

    public function update(UpdateProjectNoteData $data, ProjectNote $note, Request $request, UpdateProjectNote $updateProjectNote): RedirectResponse
    {
        Gate::authorize('update', $note);

        $updateProjectNote->handle($request->user(), $note, $data);

        return redirect()->back();
    }

    public function pin(PinProjectNoteData $data, ProjectNote $note, Request $request, PinProjectNote $pinProjectNote): RedirectResponse
    {
        Gate::authorize('pin', $note);

        $pinProjectNote->handle($request->user(), $note, $data);

        return redirect()->back();
    }

    /** React to a note. Anyone who can see it may. */
    public function react(ToggleReactionData $data, ProjectNote $note, Request $request, ToggleProjectNoteReaction $toggleReaction): RedirectResponse
    {
        $toggleReaction->handle($request->user(), $note, $data);

        return redirect()->back();
    }

    public function destroy(ProjectNote $note, Request $request, DeleteProjectNote $deleteProjectNote): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $deleteProjectNote->handle($request->user(), $note);

        return redirect()->back();
    }
}

<?php

namespace App\Mcp\Access;

use App\Mcp\Tools\AddTaskComment;
use App\Mcp\Tools\GetContainer;
use App\Mcp\Tools\GetProject;
use App\Mcp\Tools\GetProjectFile;
use App\Mcp\Tools\GetTask;
use App\Mcp\Tools\KviqiTool;
use App\Mcp\Tools\ListContainers;
use App\Mcp\Tools\ListProjectFiles;
use App\Mcp\Tools\ListSubtasks;
use App\Mcp\Tools\ListTags;
use App\Mcp\Tools\ListTaskComments;
use App\Mcp\Tools\ListTasks;
use App\Mcp\Tools\Personal;
use App\Mcp\Tools\ReadProjectChat;
use App\Mcp\Tools\ReadProjectFile;
use App\Mcp\Tools\SearchProjectFiles;
use App\Mcp\Tools\SearchWorkspace;
use App\Models\Container;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * The personal MCP server's access: the signed-in person, seeing everything they can see
 * in their own stack, and writing wherever the policies let them, as in the UI.
 *
 * A platform admin is limited to their own stack here, with a stack admin's view, so an
 * AI acting as them can't wander into other people's stacks.
 *
 * Bound as a scoped instance, and read from the signed-in user, again if that changes.
 */
class PersonToolAccess extends ToolAccess
{
    /**
     * The only tools a guest gets: reading and working on tasks, comments, files and chats in
     * the projects they are a member of, and their own todos, bookmarks and notifications.
     * Not deleting tasks (`TaskPolicy::delete`); deleting comments is only their own, and
     * assigning only reaches the project's members, whom a guest already sees.
     * Every other tool, including any added later, stays hidden from guests until it is
     * listed here.
     *
     * @var list<class-string<KviqiTool>>
     */
    public const array GUEST_TOOLS = [
        Personal\WhoAmI::class,
        SearchWorkspace::class,
        ListContainers::class,
        ListTags::class,
        GetContainer::class,
        GetProject::class,
        ReadProjectChat::class,
        ListProjectFiles::class,
        GetProjectFile::class,
        SearchProjectFiles::class,
        ReadProjectFile::class,
        Personal\UploadProjectFile::class,
        Personal\UploadProjectFileVersion::class,
        Personal\RenameProjectFile::class,
        Personal\ReReadProjectFile::class,
        Personal\AttachProjectFile::class,
        Personal\DownloadProjectFile::class,
        ListTasks::class,
        GetTask::class,
        ListSubtasks::class,
        Personal\CreateTask::class,
        Personal\UpdateTask::class,
        Personal\ChangeTaskStatus::class,
        Personal\AssignTask::class,
        ListTaskComments::class,
        AddTaskComment::class,
        Personal\DeleteTaskComment::class,
        Personal\ListTodos::class,
        Personal\CreateTodo::class,
        Personal\CompleteTodo::class,
        Personal\ReopenTodo::class,
        Personal\ListForYou::class,
        Personal\MarkNotificationRead::class,
        Personal\RemindMeLater::class,
        Personal\ClearNotification::class,
        Personal\GetNotificationSettings::class,
        Personal\UpdateNotificationSettings::class,
        Personal\ListBookmarks::class,
        Personal\AddBookmark::class,
        Personal\RemoveBookmark::class,
        Personal\ReorderBookmarks::class,
        Personal\ListMembers::class,
        Personal\ListConversations::class,
        Personal\ReadConversation::class,
        Personal\PostMessage::class,
    ];

    private ?User $viewer = null;

    public function grants(string $tool): bool
    {
        return true;
    }

    /**
     * A guest only gets the tools in `GUEST_TOOLS`.
     */
    public function grantsClass(string $toolClass): bool
    {
        $user = auth()->user();

        return ! ($user instanceof User && ! $user->canUseStackTools()) || in_array($toolClass, self::GUEST_TOOLS, true);
    }

    /**
     * The signed-in person.
     *
     * @throws AuthenticationException when nobody, or no person in a stack, is signed in
     */
    public function author(): User
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->isPerson() || ! $user->hasStack()) {
            throw new AuthenticationException('Sign in to kviqi as a person in a stack.');
        }

        return $user;
    }

    /**
     * The signed-in person, limited to their own stack. The copy is never saved.
     *
     * @throws AuthenticationException when nobody, or no person in a stack, is signed in
     */
    public function viewer(): User
    {
        $person = $this->author();

        if ($this->viewer === null || ! $this->viewer->is($person)) {
            $this->viewer = self::withinOwnStack($person);
            $this->forgetAllowedContainers();
        }

        return $this->viewer;
    }

    /**
     * Every container in the stack, before the person's visibility is applied.
     *
     * @return Builder<Container>
     */
    protected function candidateContainers(): Builder
    {
        return Container::query()->withoutGlobalScope('stack');
    }

    /**
     * A person writes on a task wherever the task policy lets them view it, as commenting does in the UI.
     */
    protected function canWriteOn(Task $task): bool
    {
        return Gate::forUser($this->viewer())->allows('view', $task);
    }

    protected function audience(): string
    {
        return 'you';
    }
}

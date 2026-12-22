<?php

use App\Actions\Docs\ListDocs;
use App\Http\Controllers\Settings\NotificationSettingsController;
use App\Http\Controllers\Web\ActivityController;
use App\Http\Controllers\Web\AgentApprovalController;
use App\Http\Controllers\Web\AgentController;
use App\Http\Controllers\Web\AgentLaneController;
use App\Http\Controllers\Web\AgentRunController;
use App\Http\Controllers\Web\AgentRuntimeController;
use App\Http\Controllers\Web\ApiTokenController;
use App\Http\Controllers\Web\BookmarkController;
use App\Http\Controllers\Web\ContainerBriefController;
use App\Http\Controllers\Web\ContainerController;
use App\Http\Controllers\Web\ContainerSavedViewController;
use App\Http\Controllers\Web\ConversationController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DeviceSignInController;
use App\Http\Controllers\Web\ForYouController;
use App\Http\Controllers\Web\OnboardingController;
use App\Http\Controllers\Web\ProjectAskController;
use App\Http\Controllers\Web\ProjectChannelController;
use App\Http\Controllers\Web\ProjectFileController;
use App\Http\Controllers\Web\ProjectNoteController;
use App\Http\Controllers\Web\RepositoryController;
use App\Http\Controllers\Web\RoutineController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\SiteController;
use App\Http\Controllers\Web\SkillController;
use App\Http\Controllers\Web\SprintSeriesController;
use App\Http\Controllers\Web\StackController;
use App\Http\Controllers\Web\StandupController;
use App\Http\Controllers\Web\StatusSetController;
use App\Http\Controllers\Web\TagController;
use App\Http\Controllers\Web\TaskCommentController;
use App\Http\Controllers\Web\TaskController;
use App\Http\Controllers\Web\TaskPullRequestController;
use App\Http\Controllers\Web\TeamController;
use App\Http\Controllers\Web\TodoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/changelog', [SiteController::class, 'changelog'])->name('changelog');
Route::get('/docs', [SiteController::class, 'docs'])->name('docs.index');
Route::get('/docs/{slug}', [SiteController::class, 'doc'])
    ->whereIn('slug', ListDocs::slugs())
    ->name('docs.show');

// For crawlers: no session or cookies, and cached for a day.
Route::withoutMiddleware('web')->middleware('cache.headers:public;max_age=86400')->group(function () {
    Route::get('/robots.txt', [SiteController::class, 'robots'])->name('site.robots');
    Route::get('/sitemap.xml', [SiteController::class, 'sitemap'])->name('site.sitemap');
});

// Without `.sh`: Laravel Cloud's web server refuses paths that end in `.sh`.
Route::get('/kviqi/install', [AgentRuntimeController::class, 'installScript'])
    ->middleware('throttle:60,1')
    ->name('runtime-install.script');
// Kept for self-hosted servers and commands copied before the move.
Route::get('/kviqi/install.sh', [AgentRuntimeController::class, 'installScript'])
    ->middleware('throttle:60,1');
Route::get('/kviqi/install.ps1', [AgentRuntimeController::class, 'windowsInstallScript'])
    ->middleware('throttle:60,1')
    ->name('runtime-install.windows-script');

// The pause link in a routine's email to its owner: signed for that routine, no sign-in needed.
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    // A short-lived download link the API and the personal MCP hand out for a project file.
    Route::get('/files/{file}/download/signed', [ProjectFileController::class, 'signedDownload'])->name('files.download.signed');
    Route::get('/routines/{routine}/email-pause', [RoutineController::class, 'confirmEmailPause'])->name('routines.email-pause');
    Route::post('/routines/{routine}/email-pause', [RoutineController::class, 'emailPause'])->name('routines.email-pause.store');
    Route::get('/notifications/unsubscribe/{user}', [NotificationSettingsController::class, 'confirmUnsubscribe'])->name('notifications.email-unsubscribe');
    Route::post('/notifications/unsubscribe/{user}', [NotificationSettingsController::class, 'unsubscribe'])->name('notifications.email-unsubscribe.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding/stack', [OnboardingController::class, 'storeStack'])->name('onboarding.stack.store');
    Route::post('/onboarding/invites/{stackInvite}/accept', [OnboardingController::class, 'acceptInvite'])->name('onboarding.invites.accept');

    Route::get('/device', [DeviceSignInController::class, 'show'])->name('device.show');
    Route::post('/device', [DeviceSignInController::class, 'approve'])
        ->middleware('throttle:device-code')
        ->name('device.approve');

    Route::middleware('has.stack')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'show'])->name('dashboard');
        Route::post('standup', [StandupController::class, 'store'])->name('standup.store');

        Route::get('/search', [SearchController::class, 'show'])->name('search.show');
        Route::get('/search/tasks', [SearchController::class, 'tasks'])->name('search.tasks');

        Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('/api-tokens/{personalAccessToken}', [ApiTokenController::class, 'destroy'])->name('api-tokens.destroy');

        // Guests work only inside the projects they're added to: no invites, teams, status
        // sets, project settings, agents, skills or routines.
        Route::middleware('not.guest')->group(function () {
            Route::post('/stack/invites', [StackController::class, 'storeInvite'])->name('stack.invites.store');

            Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
            Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
            Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('teams.destroy');

            Route::get('/status-sets', [StatusSetController::class, 'index'])->name('status-sets.index');
            Route::post('/status-sets', [StatusSetController::class, 'store'])->name('status-sets.store');
            Route::put('/status-sets/{statusSet}', [StatusSetController::class, 'update'])->name('status-sets.update');
            Route::delete('/status-sets/{statusSet}', [StatusSetController::class, 'destroy'])->name('status-sets.destroy');

            Route::post('/status-sets/{statusSet}/statuses', [StatusSetController::class, 'storeStatus'])->name('status-sets.statuses.store');
            Route::put('/status-sets/{statusSet}/statuses/order', [StatusSetController::class, 'reorderStatuses'])->name('status-sets.statuses.reorder');
            Route::put('/statuses/{status}', [StatusSetController::class, 'updateStatus'])->name('statuses.update');
            Route::delete('/statuses/{status}', [StatusSetController::class, 'destroyStatus'])->name('statuses.destroy');

            Route::get('/containers/{container}/ask', [ProjectAskController::class, 'show'])->name('containers.ask.show');
            Route::post('/containers/{container}/ask', [ProjectAskController::class, 'store'])->name('containers.ask.store');
            Route::post('/containers/{container}/chat', [ProjectChannelController::class, 'store'])->name('containers.channel.store');
            Route::put('/containers/{container}/chat', [ProjectChannelController::class, 'update'])->name('containers.channel.update');
            Route::delete('/containers/{container}/chat', [ProjectChannelController::class, 'destroy'])->name('containers.channel.destroy');
            Route::get('/containers/{container}/settings', [ContainerController::class, 'settings'])->name('containers.settings');
            Route::get('/containers/{container}/settings/status-set', [ContainerController::class, 'settingsStatusSet'])->name('containers.settings.status-set');
            Route::get('/containers/{container}/settings/delete', [ContainerController::class, 'settingsDelete'])->name('containers.settings.delete');
            Route::get('/containers/{container}/settings/repository', [ContainerController::class, 'settingsRepository'])->name('containers.settings.repository');
            Route::get('/containers/{container}/settings/agents', [ContainerController::class, 'settingsAgents'])->name('containers.settings.agents');
            Route::get('/containers/{container}/settings/skills', [ContainerController::class, 'settingsSkills'])->name('containers.settings.skills');
            Route::post('/containers/{container}/skills', [SkillController::class, 'store'])->name('containers.skills.store');
            Route::put('/containers/{container}/agent-lanes/{agent}', [AgentLaneController::class, 'update'])->name('containers.agent-lanes.update');
            Route::put('/containers/{container}/repository', [RepositoryController::class, 'link'])->name('containers.repository.link');
            Route::delete('/containers/{container}/repository', [RepositoryController::class, 'unlink'])->name('containers.repository.unlink');
            Route::post('/containers/{container}/tags', [TagController::class, 'store'])->name('tags.store');
            Route::patch('/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
            Route::post('/tags/{tag}/promote', [TagController::class, 'promote'])->name('tags.promote');

            Route::post('/sprint-series', [SprintSeriesController::class, 'store'])->name('sprint-series.store');
            Route::get('/sprint-series/{sprintSeries}/settings', [SprintSeriesController::class, 'settings'])->name('sprint-series.settings');
            Route::put('/sprint-series/{sprintSeries}', [SprintSeriesController::class, 'update'])->name('sprint-series.update');
            Route::delete('/sprint-series/{sprintSeries}', [SprintSeriesController::class, 'destroy'])->name('sprint-series.destroy');
            Route::post('/sprint-series/{sprintSeries}/next-sprint', [SprintSeriesController::class, 'storeNextSprint'])->name('sprint-series.next-sprint.store');
            Route::post('/sprint-series/carry-over-tasks', [SprintSeriesController::class, 'carryOverTasks'])->name('sprint-series.carry-over-tasks');

            Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
            Route::post('/agents', [AgentController::class, 'store'])->name('agents.store');
            Route::get('/agents/skills', [SkillController::class, 'index'])->name('skills.index');
            Route::get('/agents/{agent}', [AgentController::class, 'show'])->name('agents.show');
            Route::post('/agents/{agent}/skills', [SkillController::class, 'store'])->name('agents.skills.store');
            Route::post('/skills', [SkillController::class, 'store'])->name('skills.store');
            Route::post('/skills/import', [SkillController::class, 'import'])->middleware('throttle:30,1')->name('skills.import');
            Route::put('/skills/{skill}', [SkillController::class, 'update'])->name('skills.update');
            Route::delete('/skills/{skill}', [SkillController::class, 'destroy'])->name('skills.destroy');
            Route::put('/agents/{agent}', [AgentController::class, 'update'])->name('agents.update');
            Route::patch('/agents/{agent}/avatar', [AgentController::class, 'updateAvatar'])->name('agents.avatar.update');
            Route::delete('/agents/{agent}', [AgentController::class, 'destroy'])->name('agents.destroy');

            Route::get('/routines', [RoutineController::class, 'index'])->name('routines.index');
            Route::post('/routines', [RoutineController::class, 'store'])->name('routines.store');
            Route::get('/routines/{routine}', [RoutineController::class, 'show'])->name('routines.show');
            Route::put('/routines/{routine}', [RoutineController::class, 'update'])->name('routines.update');
            Route::post('/routines/{routine}/pause', [RoutineController::class, 'pause'])->name('routines.pause');
            Route::post('/routines/{routine}/resume', [RoutineController::class, 'resume'])->name('routines.resume');
            Route::post('/routines/{routine}/run', [RoutineController::class, 'run'])->name('routines.run');
            Route::delete('/routines/{routine}', [RoutineController::class, 'destroy'])->name('routines.destroy');

            Route::post('/tasks/{task}/agent-runs', [AgentRunController::class, 'store'])->name('tasks.agent-runs.store');
            Route::post('/tasks/{task}/agent-runs/start-work', [AgentRunController::class, 'startWork'])->name('tasks.agent-runs.start-work');
            Route::post('/agent-runs/{run}/cancel', [AgentRunController::class, 'cancel'])->name('agent-runs.cancel');

            Route::post('/inbox/channels', [ConversationController::class, 'storeChannel'])->name('inbox.channels.store');
            Route::post('/inbox/{conversation}/agents', [ConversationController::class, 'storeAgent'])->name('inbox.agents.store');
            Route::delete('/inbox/{conversation}/agents/{agent}', [ConversationController::class, 'destroyAgent'])->name('inbox.agents.destroy');
            Route::post('/inbox/{conversation}/tools', [ConversationController::class, 'storeTool'])->name('inbox.tools.store');
            Route::delete('/inbox/{conversation}/tools/{tool}', [ConversationController::class, 'destroyTool'])->name('inbox.tools.destroy');
        });

        Route::get('/containers/{container}', [ContainerController::class, 'show'])->name('containers.show');
        Route::get('/containers/{container}/tasks', [ContainerController::class, 'tasks'])->name('containers.tasks');
        Route::get('/containers/{container}/notes', [ProjectNoteController::class, 'index'])->name('containers.notes.index');
        Route::post('/containers/{container}/chats', [ConversationController::class, 'storeContainerChat'])->name('containers.chats.store');
        Route::get('/containers/{container}/chat', [ProjectChannelController::class, 'show'])->name('containers.channel.show');
        Route::post('/containers/{container}/chat/join', [ProjectChannelController::class, 'join'])->name('containers.channel.join');
        Route::post('/containers/{container}/notes', [ProjectNoteController::class, 'store'])->name('containers.notes.store');
        Route::put('/notes/{note}', [ProjectNoteController::class, 'update'])->name('notes.update');
        Route::put('/notes/{note}/pin', [ProjectNoteController::class, 'pin'])->name('notes.pin');
        Route::post('/notes/{note}/reactions', [ProjectNoteController::class, 'react'])->name('notes.reactions.store');
        Route::delete('/notes/{note}', [ProjectNoteController::class, 'destroy'])->name('notes.destroy');
        Route::get('/containers/{container}/files', [ProjectFileController::class, 'index'])->name('containers.files.index');
        Route::post('/containers/{container}/files', [ProjectFileController::class, 'store'])->name('containers.files.store');
        Route::get('/files/search', [ProjectFileController::class, 'search'])->name('files.search');
        Route::get('/tasks/{task}/files', [ProjectFileController::class, 'taskIndex'])->name('tasks.files.index');
        Route::post('/tasks/{task}/files', [ProjectFileController::class, 'storeOnTask'])->name('tasks.files.store');
        Route::get('/files/{file}', [ProjectFileController::class, 'show'])->name('files.show');
        Route::get('/files/{file}/text', [ProjectFileController::class, 'text'])->name('files.text');
        Route::get('/files/{file}/download', [ProjectFileController::class, 'download'])->name('files.download');
        Route::post('/files/{file}/versions', [ProjectFileController::class, 'storeVersion'])->name('files.versions.store');
        Route::post('/files/{file}/read', [ProjectFileController::class, 'reread'])->name('files.read');
        Route::put('/files/{file}', [ProjectFileController::class, 'update'])->name('files.update');
        Route::put('/files/{file}/attachment', [ProjectFileController::class, 'attach'])->name('files.attach');
        Route::delete('/files/{file}', [ProjectFileController::class, 'destroy'])->name('files.destroy');
        Route::get('/containers/{container}/statuses', [ContainerController::class, 'statuses'])->name('containers.statuses.index');
        Route::post('/containers/{container}/brief', [ContainerBriefController::class, 'store'])->name('containers.brief.store');
        Route::get('/containers/{container}/tags', [TagController::class, 'index'])->name('tags.index');
        Route::post('/containers', [ContainerController::class, 'store'])->name('containers.store');
        Route::put('/containers/{container}', [ContainerController::class, 'update'])->name('containers.update');
        Route::delete('/containers/{container}', [ContainerController::class, 'destroy'])->name('containers.destroy');
        Route::put('/containers/{container}/users', [ContainerController::class, 'syncUsers'])->name('containers.users.sync');
        Route::patch('/containers/{container}/default-view', [ContainerController::class, 'changeDefaultView'])->name('containers.default-view.change');
        Route::post('/containers/{container}/views', [ContainerSavedViewController::class, 'store'])->name('containers.views.store');
        Route::put('/containers/{container}/views/{view}', [ContainerSavedViewController::class, 'update'])->name('containers.views.update');
        Route::delete('/containers/{container}/views/{view}', [ContainerSavedViewController::class, 'destroy'])->name('containers.views.destroy');

        Route::patch('/tasks/bulk', [TaskController::class, 'bulkUpdate'])->name('tasks.bulk.update');
        Route::delete('/tasks/bulk', [TaskController::class, 'bulkDestroy'])->name('tasks.bulk.destroy');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::patch('/tasks/{task}/assignees', [TaskController::class, 'syncAssignees'])->name('tasks.assignees.sync');
        Route::put('/tasks/{task}/tags', [TagController::class, 'syncTask'])->name('tasks.tags.sync');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'changeStatus'])->name('tasks.status.change');
        Route::patch('/tasks/{task}/type', [TaskController::class, 'changeType'])->name('tasks.type.change');
        Route::patch('/tasks/{task}/position', [TaskController::class, 'reorder'])->name('tasks.position.reorder');
        Route::patch('/tasks/{task}/container', [TaskController::class, 'moveContainer'])->name('tasks.container.move');
        Route::post('/tasks/{task}/promote-from-backlog', [TaskController::class, 'promoteFromBacklog'])->name('tasks.promote-from-backlog');
        Route::patch('/tasks/{task}/parent', [TaskController::class, 'moveParent'])->name('tasks.parent.move');
        Route::post('/tasks/{task}/promote', [TaskController::class, 'promote'])->name('tasks.promote');
        Route::get('/tasks/{task}/subtasks', [TaskController::class, 'indexSubtasks'])->name('tasks.subtasks.index');
        Route::post('/tasks/{task}/subtasks', [TaskController::class, 'storeSubtask'])->name('tasks.subtasks.store');
        Route::patch('/tasks/{task}/subtasks/{subtask}/position', [TaskController::class, 'reorderSubtask'])->name('tasks.subtasks.position.reorder');
        Route::post('/tasks/{task}/subtasks/sync-status', [TaskController::class, 'syncSubtasksStatus'])->name('tasks.subtasks.sync-status');
        Route::post('/tasks/{task}/secondary-containers', [TaskController::class, 'attachContainer'])->name('tasks.secondary-containers.attach');
        Route::delete('/tasks/{task}/secondary-containers/{container}', [TaskController::class, 'detachContainer'])->name('tasks.secondary-containers.detach');
        Route::patch('/tasks/{task}/secondary-containers/{container}/status', [TaskController::class, 'changeSecondaryStatus'])->name('tasks.secondary-containers.status.change');
        Route::patch('/tasks/{task}/secondary-containers/{container}/position', [TaskController::class, 'reorderSecondaryPlacement'])->name('tasks.secondary-containers.position.reorder');

        Route::get('/tasks/{task}/comments', [TaskCommentController::class, 'index'])->name('tasks.comments.index');
        Route::post('/tasks/{task}/comments', [TaskCommentController::class, 'store'])->name('tasks.comments.store');
        Route::put('/comments/{comment}', [TaskCommentController::class, 'update'])->name('comments.update');
        Route::delete('/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('comments.destroy');
        Route::post('/comments/{comment}/reactions', [TaskCommentController::class, 'react'])->name('comments.reactions.store');
        Route::post('/comments/{comment}/todo', [TaskCommentController::class, 'storeTodo'])->name('comments.todo.store');

        Route::get('/tasks/{task}/pull-requests', [TaskPullRequestController::class, 'index'])->name('tasks.pull-requests.index');
        Route::post('/tasks/{task}/pull-requests', [TaskPullRequestController::class, 'store'])->middleware('throttle:30,1')->name('tasks.pull-requests.store');
        Route::delete('/tasks/{task}/pull-requests/{pullRequest}', [TaskPullRequestController::class, 'destroy'])->scopeBindings()->name('tasks.pull-requests.destroy');
        Route::post('/tasks/{task}/pull-requests/{pullRequest}/greptile-review', [TaskPullRequestController::class, 'requestGreptileReview'])->scopeBindings()->middleware(['not.guest', 'throttle:10,1'])->name('tasks.pull-requests.greptile-review');

        Route::get('/tasks/{task}/agent-runs', [AgentRunController::class, 'index'])->name('tasks.agent-runs.index');
        Route::get('/agent-runs/{run}/events', [AgentRunController::class, 'events'])->name('agent-runs.events');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
        Route::post('/activity/read', [ActivityController::class, 'markAllRead'])->name('activity.read');
        Route::get('/activity/archived', [ActivityController::class, 'archived'])->name('activity.archived');
        Route::post('/activity/archive', [ActivityController::class, 'archiveAll'])->name('activity.archive-all');
        Route::post('/activity/{notification}/archive', [ActivityController::class, 'archive'])->name('activity.archive');
        Route::delete('/activity/{notification}/archive', [ActivityController::class, 'restore'])->name('activity.restore');
        Route::post('/activity/{notification}/read', [ActivityController::class, 'markRead'])->name('activity.mark-read');
        Route::post('/activity/{notification}/group/read', [ActivityController::class, 'markGroupRead'])->name('activity.group.read');
        Route::delete('/activity/{notification}/group/read', [ActivityController::class, 'markGroupUnread'])->name('activity.group.unread');
        Route::post('/activity/{notification}/group/archive', [ActivityController::class, 'archiveGroup'])->name('activity.group.archive');
        Route::delete('/activity/{notification}/group/archive', [ActivityController::class, 'restoreGroup'])->name('activity.group.restore');
        Route::post('/activity/{notification}/group/remind', [ActivityController::class, 'remindGroup'])->name('activity.group.remind');
        Route::get('/activity/{notification}', [ActivityController::class, 'open'])->name('activity.open');

        Route::get('/for-you', [ForYouController::class, 'index'])->name('for-you.index');

        Route::get('/inbox', [ConversationController::class, 'index'])->name('inbox.index');
        Route::post('/inbox/chats', [ConversationController::class, 'storeChat'])->name('inbox.chats.store');
        Route::post('/inbox/task-chats', [ConversationController::class, 'storeTasksChat'])->name('inbox.task-chats.store');
        Route::post('/inbox/direct', [ConversationController::class, 'storeDirect'])->name('inbox.direct.store');
        Route::post('/inbox/channels/{channel}/join', [ConversationController::class, 'joinChannel'])->name('inbox.channels.join');
        Route::get('/inbox/{conversation}', [ConversationController::class, 'show'])->name('inbox.show');
        Route::patch('/inbox/{conversation}', [ConversationController::class, 'update'])->name('inbox.update');
        Route::delete('/inbox/{conversation}', [ConversationController::class, 'destroy'])->name('inbox.destroy');
        Route::post('/inbox/{conversation}/messages', [ConversationController::class, 'storeMessage'])->name('inbox.messages.store');
        Route::patch('/inbox/{conversation}/notifications', [ConversationController::class, 'updateNotifications'])->name('inbox.notifications.update');
        Route::patch('/inbox/{conversation}/tasks', [ConversationController::class, 'updateTasks'])->name('inbox.tasks.update');
        Route::post('/inbox/{conversation}/read', [ConversationController::class, 'markRead'])->name('inbox.read');
        Route::patch('/inbox/{conversation}/channel', [ConversationController::class, 'updateChannel'])->name('inbox.channel.update');
        Route::post('/inbox/{conversation}/members', [ConversationController::class, 'storeMembers'])->name('inbox.members.store');
        Route::delete('/inbox/{conversation}/members', [ConversationController::class, 'destroyMember'])->name('inbox.members.destroy');
        Route::patch('/inbox/{conversation}/messages/{message}', [ConversationController::class, 'updateMessage'])->scopeBindings()->name('inbox.messages.update');
        Route::delete('/inbox/{conversation}/messages/{message}', [ConversationController::class, 'destroyMessage'])->scopeBindings()->name('inbox.messages.destroy');
        Route::post('/inbox/{conversation}/messages/{message}/reactions', [ConversationController::class, 'react'])->scopeBindings()->name('inbox.messages.reactions.store');
        Route::post('/inbox/{conversation}/messages/{message}/todo', [ConversationController::class, 'storeMessageTodo'])->scopeBindings()->name('inbox.messages.todo.store');
        Route::post('/inbox/{conversation}/messages/{message}/task', [ConversationController::class, 'storeMessageTask'])->scopeBindings()->name('inbox.messages.task.store');
        Route::post('/inbox/approvals/{approval}/approve', [AgentApprovalController::class, 'approve'])->name('inbox.approvals.approve');
        Route::post('/inbox/approvals/{approval}/deny', [AgentApprovalController::class, 'deny'])->name('inbox.approvals.deny');
        Route::get('/inbox/approvals/{approval}/file', [AgentApprovalController::class, 'file'])->name('inbox.approvals.file');

        Route::post('/bookmarks', [BookmarkController::class, 'store'])->name('bookmarks.store');
        Route::put('/bookmarks/order', [BookmarkController::class, 'reorder'])->name('bookmarks.reorder');
        Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');

        Route::get('/todos', [TodoController::class, 'index'])->name('todos.index');
        Route::get('/todos/{todo}', [TodoController::class, 'show'])->name('todos.show');
        Route::post('/todos', [TodoController::class, 'store'])->name('todos.store');
        Route::put('/todos/{todo}', [TodoController::class, 'update'])->name('todos.update');
        Route::delete('/todos/{todo}', [TodoController::class, 'destroy'])->name('todos.destroy');
        Route::post('/todos/{todo}/complete', [TodoController::class, 'complete'])->name('todos.complete');
        Route::post('/todos/{todo}/reopen', [TodoController::class, 'reopen'])->name('todos.reopen');
    });
});

require __DIR__.'/settings.php';

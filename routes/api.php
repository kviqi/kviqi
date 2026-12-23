<?php

use App\Http\Controllers\Api\AgentApprovalController;
use App\Http\Controllers\Api\AgentConnectionController;
use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\AgentRunController;
use App\Http\Controllers\Api\AgentRuntimeController;
use App\Http\Controllers\Api\AiSettingsController;
use App\Http\Controllers\Api\ApiTokenController;
use App\Http\Controllers\Api\BookmarkController;
use App\Http\Controllers\Api\ChannelHookController;
use App\Http\Controllers\Api\ContainerBriefController;
use App\Http\Controllers\Api\ContainerController;
use App\Http\Controllers\Api\ContainerSavedViewController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DeviceSignInController;
use App\Http\Controllers\Api\ForYouController;
use App\Http\Controllers\Api\GitHubCiTriggerController;
use App\Http\Controllers\Api\GitHubIssueTriggerController;
use App\Http\Controllers\Api\GitHubSettingsController;
use App\Http\Controllers\Api\GreptileSettingsController;
use App\Http\Controllers\Api\InstanceController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\NavigationController;
use App\Http\Controllers\Api\ProjectFileController;
use App\Http\Controllers\Api\RepositoryController;
use App\Http\Controllers\Api\RoutineController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SprintSeriesController;
use App\Http\Controllers\Api\StackController;
use App\Http\Controllers\Api\StandupController;
use App\Http\Controllers\Api\StatusSetController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TaskCommentController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskPullRequestController;
use App\Http\Controllers\Api\TeamController;
use App\Http\Controllers\Api\TodoController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/register', [StackController::class, 'register'])
    ->middleware('throttle:register')
    ->name('api.register');

Route::post('/v1/auth/token', [ApiTokenController::class, 'issue'])
    ->middleware('throttle:login')
    ->name('api.auth.token');

Route::prefix('v1/auth/device')->middleware('throttle:device-code')->group(function () {
    Route::post('/start', [DeviceSignInController::class, 'start'])->name('api.auth.device.start');
    Route::post('/poll', [DeviceSignInController::class, 'poll'])->name('api.auth.device.poll');
});

Route::get('/v1/instance', [InstanceController::class, 'show'])->name('api.instance.show');

// A tool connected to a channel posts with its key, as a bearer token or in the URL. The key is
// not a Sanctum token, so these routes are outside the authenticated group and open nothing else.
Route::prefix('hooks/channel')->middleware('throttle:channel-hook')->group(function () {
    Route::post('/', [ChannelHookController::class, 'store'])->name('api.hooks.channel');
    Route::post('/{key}', [ChannelHookController::class, 'store'])->name('api.hooks.channel.key');
});

// GitHub repository webhooks sign the body with HMAC-SHA256 (`X-Hub-Signature-256`) using the
// repository's webhook secret. Outside Sanctum, opening this route only.
Route::post('/hooks/github/repositories/{repositoryPublicId}', [GitHubIssueTriggerController::class, 'webhook'])
    ->middleware('throttle:github-webhook')
    ->name('api.hooks.github.repository');

Route::prefix('v1/agent-runtime')->group(function () {
    Route::post('/pair/start', [AgentRuntimeController::class, 'startPairing'])
        ->middleware('throttle:device-code')
        ->name('api.agent-runtime.pair.start');
    Route::post('/pair/poll', [AgentRuntimeController::class, 'pollPairing'])
        ->middleware('throttle:device-code')
        ->name('api.agent-runtime.pair.poll');
    Route::post('/sync', [AgentRuntimeController::class, 'sync'])
        ->middleware('runtime')
        ->name('api.agent-runtime.sync');
    Route::post('/attempts/{attempt}/github-login', [AgentRuntimeController::class, 'gitHubLogin'])
        ->middleware('runtime')
        ->name('api.agent-runtime.github-login');
});

Route::prefix('v1')->middleware(['auth:sanctum', 'abilities:*'])->group(function () {
    Route::get('/me', [MeController::class, 'show'])->name('api.me.show');

    Route::delete('/auth/token', [ApiTokenController::class, 'destroyCurrent'])->name('api.auth.token.destroy');

    Route::post('/stack', [StackController::class, 'createStack'])->name('api.stack.store');
    Route::get('/invites/pending', [StackController::class, 'pendingInvites'])->name('api.invites.pending');
    Route::post('/invites/{stackInvite}/accept', [StackController::class, 'acceptInvite'])->name('api.invites.accept');

    Route::middleware('has.stack')->group(function () {
        Route::get('/navigation', [NavigationController::class, 'show'])->name('api.navigation.show');

        Route::get('/dashboard', [DashboardController::class, 'show'])->name('api.dashboard.show');

        Route::get('/search', [SearchController::class, 'show'])->name('api.search.show');

        Route::get('/standup', [StandupController::class, 'index'])->name('api.standup.index');
        Route::post('/standup', [StandupController::class, 'store'])->name('api.standup.store');

        Route::get('/stack', [StackController::class, 'show'])->name('api.stack.show');
        Route::get('/users', [StackController::class, 'indexUsers'])->name('api.users.index');

        Route::get('/api-tokens', [ApiTokenController::class, 'index'])->name('api.api-tokens.index');
        Route::post('/api-tokens', [ApiTokenController::class, 'store'])->name('api.api-tokens.store');
        Route::delete('/api-tokens/{personalAccessToken}', [ApiTokenController::class, 'destroy'])->name('api.api-tokens.destroy');

        Route::get('/tasks/{task}/agent-runs', [AgentRunController::class, 'index'])->name('api.tasks.agent-runs.index');
        Route::get('/agent-runs/{run}', [AgentRunController::class, 'show'])->name('api.agent-runs.show');
        Route::get('/agent-runs/{run}/events', [AgentRunController::class, 'events'])->name('api.agent-runs.events');

        // Guests work only inside the projects they're added to: no stack settings, invites,
        // agents, routines, runtimes, teams or status sets.
        Route::middleware('not.guest')->group(function () {
            Route::put('/users/role', [StackController::class, 'updateUserRole'])->name('api.users.role.update');
            Route::delete('/users', [StackController::class, 'destroyUser'])->name('api.users.destroy');

            Route::get('/ai-settings', [AiSettingsController::class, 'show'])->name('api.ai-settings.show');
            Route::put('/ai-settings', [AiSettingsController::class, 'update'])->name('api.ai-settings.update');

            Route::get('/github-settings', [GitHubSettingsController::class, 'show'])->name('api.github-settings.show');
            Route::put('/github-settings', [GitHubSettingsController::class, 'update'])->name('api.github-settings.update');
            Route::delete('/github-settings', [GitHubSettingsController::class, 'destroy'])->name('api.github-settings.destroy');

            Route::get('/greptile-settings', [GreptileSettingsController::class, 'show'])->name('api.greptile-settings.show');
            Route::put('/greptile-settings', [GreptileSettingsController::class, 'update'])->name('api.greptile-settings.update');
            Route::put('/greptile-settings/minimum-score', [GreptileSettingsController::class, 'minimumScore'])->name('api.greptile-settings.minimum-score');
            Route::delete('/greptile-settings', [GreptileSettingsController::class, 'destroy'])->name('api.greptile-settings.destroy');

            Route::get('/repositories', [RepositoryController::class, 'index'])->name('api.repositories.index');
            Route::get('/repositories/github', [RepositoryController::class, 'github'])->name('api.repositories.github');
            Route::post('/repositories', [RepositoryController::class, 'store'])->name('api.repositories.store');
            Route::put('/repositories/{repository}', [RepositoryController::class, 'update'])->name('api.repositories.update');
            Route::delete('/repositories/{repository}', [RepositoryController::class, 'destroy'])->name('api.repositories.destroy');
            Route::post('/repositories/{repository}/webhook-secret', [GitHubIssueTriggerController::class, 'rotateSecret'])->name('api.repositories.webhook-secret.rotate');

            Route::get('/github-issue-triggers', [GitHubIssueTriggerController::class, 'index'])->name('api.github-issue-triggers.index');
            Route::post('/github-issue-triggers', [GitHubIssueTriggerController::class, 'store'])->name('api.github-issue-triggers.store');
            Route::put('/github-issue-triggers/{trigger}', [GitHubIssueTriggerController::class, 'update'])->name('api.github-issue-triggers.update');
            Route::delete('/github-issue-triggers/{trigger}', [GitHubIssueTriggerController::class, 'destroy'])->name('api.github-issue-triggers.destroy');
            Route::get('/github-issue-triggers/{trigger}/events', [GitHubIssueTriggerController::class, 'events'])->name('api.github-issue-triggers.events.index');

            Route::get('/github-ci-triggers', [GitHubCiTriggerController::class, 'index'])->name('api.github-ci-triggers.index');
            Route::post('/github-ci-triggers', [GitHubCiTriggerController::class, 'store'])->name('api.github-ci-triggers.store');
            Route::put('/github-ci-triggers/{trigger}', [GitHubCiTriggerController::class, 'update'])->name('api.github-ci-triggers.update');
            Route::delete('/github-ci-triggers/{trigger}', [GitHubCiTriggerController::class, 'destroy'])->name('api.github-ci-triggers.destroy');
            Route::get('/github-ci-triggers/{trigger}/events', [GitHubCiTriggerController::class, 'events'])->name('api.github-ci-triggers.events.index');

            Route::get('/stack/invites', [StackController::class, 'indexInvites'])->name('api.stack.invites.index');
            Route::post('/stack/invites', [StackController::class, 'storeInvite'])->name('api.stack.invites.store');
            Route::delete('/stack/invites/{stackInvite}', [StackController::class, 'destroyInvite'])->name('api.stack.invites.destroy');

            Route::get('/agents', [AgentController::class, 'index'])->name('api.agents.index');
            Route::post('/agents', [AgentController::class, 'store'])->name('api.agents.store');
            Route::get('/agents/{agent}', [AgentController::class, 'show'])->name('api.agents.show');
            Route::get('/agents/{agent}/runs', [AgentController::class, 'runs'])->name('api.agents.runs.index');
            Route::put('/agents/{agent}', [AgentController::class, 'update'])->name('api.agents.update');
            Route::patch('/agents/{agent}/avatar', [AgentController::class, 'updateAvatar'])->name('api.agents.avatar.update');
            Route::delete('/agents/{agent}', [AgentController::class, 'destroy'])->name('api.agents.destroy');

            Route::get('/routines', [RoutineController::class, 'index'])->name('api.routines.index');
            Route::post('/routines', [RoutineController::class, 'store'])->name('api.routines.store');
            Route::get('/routine-settings', [RoutineController::class, 'settings'])->name('api.routine-settings.show');
            Route::put('/routine-settings', [RoutineController::class, 'updateSettings'])->name('api.routine-settings.update');
            Route::get('/routines/{routine}', [RoutineController::class, 'show'])->name('api.routines.show');
            Route::get('/routines/{routine}/runs', [RoutineController::class, 'runs'])->name('api.routines.runs.index');
            Route::put('/routines/{routine}', [RoutineController::class, 'update'])->name('api.routines.update');
            Route::post('/routines/{routine}/pause', [RoutineController::class, 'pause'])->name('api.routines.pause');
            Route::post('/routines/{routine}/resume', [RoutineController::class, 'resume'])->name('api.routines.resume');
            Route::post('/routines/{routine}/run', [RoutineController::class, 'run'])->name('api.routines.run');
            Route::delete('/routines/{routine}', [RoutineController::class, 'destroy'])->name('api.routines.destroy');

            Route::get('/agent-runtimes', [AgentRuntimeController::class, 'index'])->name('api.agent-runtimes.index');
            Route::patch('/agent-runtimes/{runtime}', [AgentRuntimeController::class, 'update'])->name('api.agent-runtimes.update');
            Route::delete('/agent-runtimes/{runtime}', [AgentRuntimeController::class, 'destroy'])->name('api.agent-runtimes.destroy');

            Route::get('/agent-connections', [AgentConnectionController::class, 'index'])->name('api.agent-connections.index');
            Route::post('/agent-connections', [AgentConnectionController::class, 'store'])->name('api.agent-connections.store');
            Route::get('/agent-connections/{connection}', [AgentConnectionController::class, 'show'])->name('api.agent-connections.show');
            Route::put('/agent-connections/{connection}', [AgentConnectionController::class, 'update'])->name('api.agent-connections.update');
            Route::delete('/agent-connections/{connection}', [AgentConnectionController::class, 'destroy'])->name('api.agent-connections.destroy');
            Route::post('/agent-connections/{connection}/refresh', [AgentConnectionController::class, 'refresh'])->name('api.agent-connections.refresh');
            Route::put('/agent-connections/{connection}/tools', [AgentConnectionController::class, 'updateTool'])->name('api.agent-connections.tools.update');
            Route::post('/agent-connections/{connection}/grants', [AgentConnectionController::class, 'grant'])->name('api.agent-connections.grants.store');
            Route::delete('/agent-connections/{connection}/grants', [AgentConnectionController::class, 'revoke'])->name('api.agent-connections.grants.destroy');

            Route::post('/tasks/{task}/agent-runs', [AgentRunController::class, 'store'])->name('api.tasks.agent-runs.store');
            Route::post('/tasks/{task}/agent-runs/start-work', [AgentRunController::class, 'startWork'])->name('api.tasks.agent-runs.start-work');
            Route::post('/agent-runs/{run}/cancel', [AgentRunController::class, 'cancel'])->name('api.agent-runs.cancel');

            Route::get('/teams', [TeamController::class, 'index'])->name('api.teams.index');
            Route::post('/teams', [TeamController::class, 'store'])->name('api.teams.store');
            Route::put('/teams/{team}', [TeamController::class, 'update'])->name('api.teams.update');
            Route::delete('/teams/{team}', [TeamController::class, 'destroy'])->name('api.teams.destroy');

            Route::get('/status-sets', [StatusSetController::class, 'index'])->name('api.status-sets.index');
            Route::post('/status-sets', [StatusSetController::class, 'store'])->name('api.status-sets.store');
            Route::put('/status-sets/{statusSet}', [StatusSetController::class, 'update'])->name('api.status-sets.update');
            Route::delete('/status-sets/{statusSet}', [StatusSetController::class, 'destroy'])->name('api.status-sets.destroy');

            Route::post('/status-sets/{statusSet}/statuses', [StatusSetController::class, 'storeStatus'])->name('api.status-sets.statuses.store');
            Route::put('/status-sets/{statusSet}/statuses/order', [StatusSetController::class, 'reorderStatuses'])->name('api.status-sets.statuses.reorder');
            Route::put('/statuses/{status}', [StatusSetController::class, 'updateStatus'])->name('api.statuses.update');
            Route::delete('/statuses/{status}', [StatusSetController::class, 'destroyStatus'])->name('api.statuses.destroy');

            Route::post('/containers/{container}/tags', [TagController::class, 'store'])->name('api.tags.store');
            Route::patch('/tags/{tag}', [TagController::class, 'update'])->name('api.tags.update');
            Route::post('/tags/{tag}/promote', [TagController::class, 'promote'])->name('api.tags.promote');
            Route::get('/containers/{container}/repository', [RepositoryController::class, 'showContainer'])->name('api.containers.repository.show');
            Route::put('/containers/{container}/repository', [RepositoryController::class, 'link'])->name('api.containers.repository.link');
            Route::delete('/containers/{container}/repository', [RepositoryController::class, 'unlink'])->name('api.containers.repository.unlink');

            Route::get('/sprint-series', [SprintSeriesController::class, 'index'])->name('api.sprint-series.index');
            Route::get('/sprint-series/{sprintSeries}', [SprintSeriesController::class, 'show'])->name('api.sprint-series.show');
            Route::post('/sprint-series', [SprintSeriesController::class, 'store'])->name('api.sprint-series.store');
            Route::put('/sprint-series/{sprintSeries}', [SprintSeriesController::class, 'update'])->name('api.sprint-series.update');
            Route::delete('/sprint-series/{sprintSeries}', [SprintSeriesController::class, 'destroy'])->name('api.sprint-series.destroy');
            Route::post('/sprint-series/{sprintSeries}/next-sprint', [SprintSeriesController::class, 'storeNextSprint'])->name('api.sprint-series.next-sprint.store');
            Route::post('/sprint-series/carry-over-tasks', [SprintSeriesController::class, 'carryOverTasks'])->name('api.sprint-series.carry-over-tasks');

            Route::get('/chat-agents', [ConversationController::class, 'chatAgents'])->name('api.chat-agents.index');
            Route::post('/conversations/{conversation}/agents', [ConversationController::class, 'storeAgent'])->name('api.conversations.agents.store');
            Route::delete('/conversations/{conversation}/agents/{agent}', [ConversationController::class, 'destroyAgent'])->name('api.conversations.agents.destroy');
            Route::post('/channels', [ConversationController::class, 'storeChannel'])->name('api.channels.store');
            Route::post('/channels/{conversation}/tools', [ConversationController::class, 'storeTool'])->name('api.channels.tools.store');
            Route::delete('/channels/{conversation}/tools/{tool}', [ConversationController::class, 'destroyTool'])->name('api.channels.tools.destroy');
        });

        Route::get('/containers', [ContainerController::class, 'index'])->name('api.containers.index');
        Route::get('/containers/{container}', [ContainerController::class, 'show'])->name('api.containers.show');
        Route::get('/containers/{container}/tasks', [ContainerController::class, 'tasks'])->name('api.containers.tasks');
        Route::get('/containers/{container}/statuses', [ContainerController::class, 'statuses'])->name('api.containers.statuses.index');
        Route::get('/containers/{container}/files', [ProjectFileController::class, 'index'])->name('api.containers.files.index');
        Route::get('/files/search', [ProjectFileController::class, 'search'])->name('api.files.search');
        Route::get('/tasks/{task}/files', [ProjectFileController::class, 'taskIndex'])->name('api.tasks.files.index');
        Route::get('/files/{file}', [ProjectFileController::class, 'show'])->name('api.files.show');
        Route::get('/files/{file}/text', [ProjectFileController::class, 'text'])->name('api.files.text');
        Route::get('/files/{file}/download', [ProjectFileController::class, 'download'])->name('api.files.download');
        Route::get('/containers/{container}/brief', [ContainerBriefController::class, 'show'])->name('api.containers.brief.show');
        Route::post('/containers/{container}/brief', [ContainerBriefController::class, 'store'])->name('api.containers.brief.store');
        Route::get('/containers/{container}/tags', [TagController::class, 'index'])->name('api.tags.index');
        Route::post('/containers', [ContainerController::class, 'store'])->name('api.containers.store');
        Route::put('/containers/{container}', [ContainerController::class, 'update'])->name('api.containers.update');
        Route::delete('/containers/{container}', [ContainerController::class, 'destroy'])->name('api.containers.destroy');
        Route::post('/containers/{container}/files', [ProjectFileController::class, 'store'])->name('api.containers.files.store');
        Route::post('/tasks/{task}/files', [ProjectFileController::class, 'storeOnTask'])->name('api.tasks.files.store');
        Route::post('/files/{file}/versions', [ProjectFileController::class, 'storeVersion'])->name('api.files.versions.store');
        Route::post('/files/{file}/read', [ProjectFileController::class, 'reread'])->name('api.files.read');
        Route::put('/files/{file}', [ProjectFileController::class, 'update'])->name('api.files.update');
        Route::put('/files/{file}/attachment', [ProjectFileController::class, 'attach'])->name('api.files.attach');
        Route::delete('/files/{file}', [ProjectFileController::class, 'destroy'])->name('api.files.destroy');
        Route::put('/containers/{container}/users', [ContainerController::class, 'syncUsers'])->name('api.containers.users.sync');
        Route::patch('/containers/{container}/default-view', [ContainerController::class, 'changeDefaultView'])->name('api.containers.default-view.change');
        Route::post('/containers/{container}/views', [ContainerSavedViewController::class, 'store'])->name('api.containers.views.store');
        Route::put('/containers/{container}/views/{view}', [ContainerSavedViewController::class, 'update'])->name('api.containers.views.update');
        Route::delete('/containers/{container}/views/{view}', [ContainerSavedViewController::class, 'destroy'])->name('api.containers.views.destroy');

        Route::get('/tasks', [TaskController::class, 'index'])->name('api.tasks.index');
        Route::patch('/tasks/bulk', [TaskController::class, 'bulkUpdate'])->name('api.tasks.bulk.update');
        Route::delete('/tasks/bulk', [TaskController::class, 'bulkDestroy'])->name('api.tasks.bulk.destroy');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('api.tasks.show');
        Route::post('/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
        Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('api.tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
        Route::patch('/tasks/{task}/assignees', [TaskController::class, 'syncAssignees'])->name('api.tasks.assignees.sync');
        Route::put('/tasks/{task}/tags', [TagController::class, 'syncTask'])->name('api.tasks.tags.sync');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'changeStatus'])->name('api.tasks.status.change');
        Route::patch('/tasks/{task}/type', [TaskController::class, 'changeType'])->name('api.tasks.type.change');
        Route::patch('/tasks/{task}/position', [TaskController::class, 'reorder'])->name('api.tasks.position.reorder');
        Route::patch('/tasks/{task}/container', [TaskController::class, 'moveContainer'])->name('api.tasks.container.move');
        Route::post('/tasks/{task}/promote-from-backlog', [TaskController::class, 'promoteFromBacklog'])->name('api.tasks.promote-from-backlog');
        Route::patch('/tasks/{task}/parent', [TaskController::class, 'moveParent'])->name('api.tasks.parent.move');
        Route::post('/tasks/{task}/promote', [TaskController::class, 'promote'])->name('api.tasks.promote');
        Route::get('/tasks/{task}/subtasks', [TaskController::class, 'indexSubtasks'])->name('api.tasks.subtasks.index');
        Route::post('/tasks/{task}/subtasks', [TaskController::class, 'storeSubtask'])->name('api.tasks.subtasks.store');
        Route::patch('/tasks/{task}/subtasks/{subtask}/position', [TaskController::class, 'reorderSubtask'])->name('api.tasks.subtasks.position.reorder');
        Route::post('/tasks/{task}/subtasks/sync-status', [TaskController::class, 'syncSubtasksStatus'])->name('api.tasks.subtasks.sync-status');
        Route::post('/tasks/{task}/secondary-containers', [TaskController::class, 'attachContainer'])->name('api.tasks.secondary-containers.attach');
        Route::delete('/tasks/{task}/secondary-containers/{container}', [TaskController::class, 'detachContainer'])->name('api.tasks.secondary-containers.detach');
        Route::patch('/tasks/{task}/secondary-containers/{container}/status', [TaskController::class, 'changeSecondaryStatus'])->name('api.tasks.secondary-containers.status.change');
        Route::patch('/tasks/{task}/secondary-containers/{container}/position', [TaskController::class, 'reorderSecondaryPlacement'])->name('api.tasks.secondary-containers.position.reorder');
        Route::get('/tasks/{task}/activity', [TaskController::class, 'activity'])->name('api.tasks.activity');

        Route::get('/tasks/{task}/comments', [TaskCommentController::class, 'index'])->name('api.tasks.comments.index');
        Route::post('/tasks/{task}/comments', [TaskCommentController::class, 'store'])->name('api.tasks.comments.store');
        Route::put('/comments/{comment}', [TaskCommentController::class, 'update'])->name('api.comments.update');
        Route::delete('/comments/{comment}', [TaskCommentController::class, 'destroy'])->name('api.comments.destroy');
        Route::post('/comments/{comment}/reactions', [TaskCommentController::class, 'react'])->name('api.comments.reactions.store');
        Route::post('/comments/{comment}/todo', [TaskCommentController::class, 'storeTodo'])->name('api.comments.todo.store');

        Route::get('/tasks/{task}/pull-requests', [TaskPullRequestController::class, 'index'])->name('api.tasks.pull-requests.index');
        Route::post('/tasks/{task}/pull-requests', [TaskPullRequestController::class, 'store'])->middleware('throttle:30,1')->name('api.tasks.pull-requests.store');
        Route::delete('/tasks/{task}/pull-requests/{pullRequest}', [TaskPullRequestController::class, 'destroy'])->scopeBindings()->name('api.tasks.pull-requests.destroy');
        Route::post('/tasks/{task}/pull-requests/{pullRequest}/greptile-review', [TaskPullRequestController::class, 'requestGreptileReview'])->scopeBindings()->middleware(['not.guest', 'throttle:10,1'])->name('api.tasks.pull-requests.greptile-review');

        Route::get('/conversations', [ConversationController::class, 'index'])->name('api.conversations.index');
        Route::get('/chats', [ConversationController::class, 'chats'])->name('api.chats.index');
        Route::post('/conversations/chats', [ConversationController::class, 'storeChat'])->name('api.conversations.chats.store');
        Route::post('/conversations/task-chats', [ConversationController::class, 'storeTasksChat'])->name('api.conversations.task-chats.store');
        Route::post('/conversations/direct', [ConversationController::class, 'storeDirect'])->name('api.conversations.direct.store');
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('api.conversations.show');
        Route::patch('/conversations/{conversation}', [ConversationController::class, 'update'])->name('api.conversations.update');
        Route::delete('/conversations/{conversation}', [ConversationController::class, 'destroy'])->name('api.conversations.destroy');
        Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'storeMessage'])->name('api.conversations.messages.store');
        Route::post('/conversations/{conversation}/read', [ConversationController::class, 'markRead'])->name('api.conversations.read');
        Route::patch('/conversations/{conversation}/messages/{message}', [ConversationController::class, 'updateMessage'])->scopeBindings()->name('api.conversations.messages.update');
        Route::delete('/conversations/{conversation}/messages/{message}', [ConversationController::class, 'destroyMessage'])->scopeBindings()->name('api.conversations.messages.destroy');
        Route::post('/conversations/{conversation}/messages/{message}/reactions', [ConversationController::class, 'react'])->scopeBindings()->name('api.conversations.messages.reactions.store');
        Route::post('/conversations/{conversation}/messages/{message}/todo', [ConversationController::class, 'storeMessageTodo'])->scopeBindings()->name('api.conversations.messages.todo.store');
        Route::post('/conversations/{conversation}/messages/{message}/task', [ConversationController::class, 'storeMessageTask'])->scopeBindings()->name('api.conversations.messages.task.store');
        Route::get('/conversations/{conversation}/tasks', [ConversationController::class, 'tasks'])->name('api.conversations.tasks.index');
        Route::patch('/conversations/{conversation}/tasks', [ConversationController::class, 'updateTasks'])->name('api.conversations.tasks.update');
        Route::post('/conversations/{conversation}/members', [ConversationController::class, 'storeMembers'])->name('api.conversations.members.store');
        Route::delete('/conversations/{conversation}/members', [ConversationController::class, 'destroyMember'])->name('api.conversations.members.destroy');

        Route::get('/channels', [ConversationController::class, 'channels'])->name('api.channels.index');
        Route::post('/channels/{channel}/join', [ConversationController::class, 'joinChannel'])->name('api.channels.join');
        Route::patch('/channels/{conversation}', [ConversationController::class, 'updateChannel'])->name('api.channels.update');
        Route::get('/channels/{conversation}/tools', [ConversationController::class, 'tools'])->name('api.channels.tools.index');
        Route::post('/approvals/{approval}/approve', [AgentApprovalController::class, 'approve'])->name('api.approvals.approve');
        Route::post('/approvals/{approval}/deny', [AgentApprovalController::class, 'deny'])->name('api.approvals.deny');
        Route::get('/approvals/{approval}/file', [AgentApprovalController::class, 'file'])->name('api.approvals.file');

        Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('api.bookmarks.index');
        Route::post('/bookmarks', [BookmarkController::class, 'store'])->name('api.bookmarks.store');
        Route::put('/bookmarks/order', [BookmarkController::class, 'reorder'])->name('api.bookmarks.reorder');
        Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('api.bookmarks.destroy');

        Route::get('/for-you', [ForYouController::class, 'index'])->name('api.for-you.index');
        Route::get('/for-you/counts', [ForYouController::class, 'counts'])->name('api.for-you.counts');

        Route::get('/todos', [TodoController::class, 'index'])->name('api.todos.index');
        Route::get('/todos/counts', [TodoController::class, 'counts'])->name('api.todos.counts');
        Route::get('/todos/{todo}', [TodoController::class, 'show'])->name('api.todos.show');
        Route::post('/todos', [TodoController::class, 'store'])->name('api.todos.store');
        Route::put('/todos/{todo}', [TodoController::class, 'update'])->name('api.todos.update');
        Route::delete('/todos/{todo}', [TodoController::class, 'destroy'])->name('api.todos.destroy');
        Route::post('/todos/{todo}/complete', [TodoController::class, 'complete'])->name('api.todos.complete');
        Route::post('/todos/{todo}/reopen', [TodoController::class, 'reopen'])->name('api.todos.reopen');
    });
});

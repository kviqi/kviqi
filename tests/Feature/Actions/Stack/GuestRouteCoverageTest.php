<?php

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * The stack routes a guest may reach. Each one either works inside the guest's own projects
 * (route binding and policies limit it to them) or belongs to the guest themselves. Every
 * other stack route must sit behind the `not.guest` middleware, so a new route is closed to
 * guests until someone adds it here on purpose.
 *
 * Deliberate: `api.stack.show` (the stack's name) and the guest's own API tokens. The agent-run
 * and approval routes stay open so the task page and inbox keep working, but they give a guest
 * nothing: the run panel comes back empty, `AiRunPolicy` shows them only runs they requested,
 * and `AiApprovalPolicy` lets only people who may start agents decide.
 *
 * @return list<string>
 */
function guestAllowedRoutes(): array
{
    return [
        // Web
        'dashboard', 'standup.store', 'search.show', 'search.tasks', 'api-tokens.store', 'api-tokens.destroy',
        'containers.show', 'containers.tasks', 'containers.notes.index', 'containers.chats.store',
        'containers.channel.show', 'containers.channel.join', 'containers.notes.store',
        'notes.update', 'notes.pin', 'notes.reactions.store', 'notes.destroy',
        'containers.files.index', 'containers.files.store', 'files.search', 'tasks.files.index', 'tasks.files.store',
        'files.show', 'files.text', 'files.download', 'files.versions.store', 'files.read', 'files.update',
        'files.attach', 'files.destroy',
        'containers.statuses.index', 'containers.brief.store', 'tags.index', 'containers.store',
        'containers.update', 'containers.destroy', 'containers.users.sync', 'containers.default-view.change',
        'containers.views.store', 'containers.views.update', 'containers.views.destroy',
        'tasks.bulk.update', 'tasks.bulk.destroy', 'tasks.show', 'tasks.store', 'tasks.update', 'tasks.destroy',
        'tasks.assignees.sync', 'tasks.tags.sync', 'tasks.status.change', 'tasks.type.change',
        'tasks.position.reorder', 'tasks.container.move', 'tasks.promote-from-backlog', 'tasks.parent.move',
        'tasks.promote', 'tasks.subtasks.index', 'tasks.subtasks.store', 'tasks.subtasks.position.reorder',
        'tasks.subtasks.sync-status', 'tasks.secondary-containers.attach', 'tasks.secondary-containers.detach',
        'tasks.secondary-containers.status.change', 'tasks.secondary-containers.position.reorder',
        'tasks.comments.index', 'tasks.comments.store', 'comments.update', 'comments.destroy',
        'comments.reactions.store', 'comments.todo.store',
        'tasks.pull-requests.index', 'tasks.pull-requests.store', 'tasks.pull-requests.destroy',
        'tasks.agent-runs.index', 'agent-runs.events',
        'activity.index', 'activity.read', 'activity.archived', 'activity.archive-all', 'activity.archive',
        'activity.restore', 'activity.mark-read', 'activity.open',
        'activity.group.read', 'activity.group.unread', 'activity.group.archive', 'activity.group.restore',
        'activity.group.remind', 'for-you.index',
        'inbox.index', 'inbox.chats.store', 'inbox.task-chats.store', 'inbox.direct.store', 'inbox.channels.join',
        'inbox.show', 'inbox.update', 'inbox.destroy', 'inbox.messages.store', 'inbox.notifications.update',
        'inbox.tasks.update', 'inbox.read', 'inbox.channel.update', 'inbox.members.store', 'inbox.members.destroy',
        'inbox.messages.update', 'inbox.messages.destroy', 'inbox.messages.reactions.store',
        'inbox.messages.todo.store', 'inbox.messages.task.store',
        'inbox.approvals.approve', 'inbox.approvals.deny', 'inbox.approvals.file',
        'bookmarks.store', 'bookmarks.reorder', 'bookmarks.destroy',
        'todos.index', 'todos.show', 'todos.store', 'todos.update', 'todos.destroy', 'todos.complete', 'todos.reopen',
        'connect-ai.show', 'connect-ai.apps.revoke',

        // API
        'api.navigation.show', 'api.dashboard.show', 'api.search.show', 'api.standup.index', 'api.standup.store',
        'api.stack.show', 'api.users.index',
        'api.api-tokens.index', 'api.api-tokens.store', 'api.api-tokens.destroy',
        'api.tasks.agent-runs.index', 'api.agent-runs.show', 'api.agent-runs.events',
        'api.containers.index', 'api.containers.show', 'api.containers.tasks', 'api.containers.statuses.index',
        'api.containers.files.index', 'api.files.search', 'api.tasks.files.index', 'api.files.show',
        'api.files.text', 'api.files.download', 'api.containers.brief.show', 'api.containers.brief.store',
        'api.tags.index', 'api.containers.store', 'api.containers.update', 'api.containers.destroy',
        'api.containers.files.store', 'api.tasks.files.store', 'api.files.versions.store', 'api.files.read',
        'api.files.update', 'api.files.attach', 'api.files.destroy', 'api.containers.users.sync',
        'api.containers.default-view.change', 'api.containers.views.store', 'api.containers.views.update',
        'api.containers.views.destroy',
        'api.tasks.index', 'api.tasks.bulk.update', 'api.tasks.bulk.destroy', 'api.tasks.show', 'api.tasks.store',
        'api.tasks.update', 'api.tasks.destroy', 'api.tasks.assignees.sync', 'api.tasks.tags.sync',
        'api.tasks.status.change', 'api.tasks.type.change', 'api.tasks.position.reorder',
        'api.tasks.container.move', 'api.tasks.promote-from-backlog', 'api.tasks.parent.move', 'api.tasks.promote',
        'api.tasks.subtasks.index', 'api.tasks.subtasks.store', 'api.tasks.subtasks.position.reorder',
        'api.tasks.subtasks.sync-status', 'api.tasks.secondary-containers.attach',
        'api.tasks.secondary-containers.detach', 'api.tasks.secondary-containers.status.change',
        'api.tasks.secondary-containers.position.reorder', 'api.tasks.activity',
        'api.tasks.comments.index', 'api.tasks.comments.store', 'api.comments.update', 'api.comments.destroy',
        'api.comments.reactions.store', 'api.comments.todo.store',
        'api.tasks.pull-requests.index', 'api.tasks.pull-requests.store', 'api.tasks.pull-requests.destroy',
        'api.conversations.index', 'api.chats.index', 'api.conversations.chats.store',
        'api.conversations.task-chats.store', 'api.conversations.direct.store', 'api.conversations.show',
        'api.conversations.update', 'api.conversations.destroy', 'api.conversations.messages.store',
        'api.conversations.read', 'api.conversations.messages.update', 'api.conversations.messages.destroy',
        'api.conversations.messages.reactions.store', 'api.conversations.messages.todo.store',
        'api.conversations.messages.task.store', 'api.conversations.tasks.index', 'api.conversations.tasks.update',
        'api.conversations.members.store', 'api.conversations.members.destroy',
        'api.channels.index', 'api.channels.join', 'api.channels.update', 'api.channels.tools.index',
        'api.approvals.approve', 'api.approvals.deny', 'api.approvals.file',
        'api.bookmarks.index', 'api.bookmarks.store', 'api.bookmarks.reorder', 'api.bookmarks.destroy',
        'api.for-you.index', 'api.for-you.counts',
        'api.todos.index', 'api.todos.counts', 'api.todos.show', 'api.todos.store', 'api.todos.update',
        'api.todos.destroy', 'api.todos.complete', 'api.todos.reopen',
    ];
}

/**
 * @return list<RoutingRoute>
 */
function stackRoutes(): array
{
    return array_values(array_filter(
        Route::getRoutes()->getRoutes(),
        fn (RoutingRoute $route): bool => in_array('has.stack', $route->gatherMiddleware(), true),
    ));
}

it('closes every stack route to guests unless it is on the guest list', function (): void {
    $open = collect(stackRoutes())
        ->reject(fn (RoutingRoute $route): bool => in_array('not.guest', $route->gatherMiddleware(), true))
        ->map(fn (RoutingRoute $route): string => $route->getName() ?? $route->methods()[0].' '.$route->uri())
        ->reject(fn (string $name): bool => in_array($name, guestAllowedRoutes(), true))
        ->values()
        ->all();

    expect($open)->toBe([]);
});

it('lists only stack routes that exist and are open to guests', function (): void {
    $open = collect(stackRoutes())
        ->reject(fn (RoutingRoute $route): bool => in_array('not.guest', $route->gatherMiddleware(), true))
        ->map(fn (RoutingRoute $route): ?string => $route->getName())
        ->filter()
        ->all();

    expect(array_values(array_diff(guestAllowedRoutes(), $open)))->toBe([]);
});

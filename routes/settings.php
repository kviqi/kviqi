<?php

use App\Http\Controllers\Settings\NotificationSettingsController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Web\AgentConnectionController;
use App\Http\Controllers\Web\AgentRuntimeController;
use App\Http\Controllers\Web\AiSettingsController;
use App\Http\Controllers\Web\ExportController;
use App\Http\Controllers\Web\GitHubCiTriggerController;
use App\Http\Controllers\Web\GitHubIssueTriggerController;
use App\Http\Controllers\Web\GitHubSettingsController;
use App\Http\Controllers\Web\GreptileSettingsController;
use App\Http\Controllers\Web\MailSettingsController;
use App\Http\Controllers\Web\McpConnectionController;
use App\Http\Controllers\Web\PersonalityPresetController;
use App\Http\Controllers\Web\RepositoryController;
use App\Http\Controllers\Web\RoutineController;
use App\Http\Controllers\Web\StackController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
    Route::inertia('settings/interface', 'settings/interface')->name('interface.edit');

    Route::get('settings/notifications', [NotificationSettingsController::class, 'edit'])->name('notifications-settings.edit');
    Route::put('settings/notifications', [NotificationSettingsController::class, 'update'])->name('notifications-settings.update');
});

Route::middleware(['auth', 'verified', 'has.stack'])->group(function () {
    Route::get('settings/connect-ai', [McpConnectionController::class, 'show'])->name('connect-ai.show');
    Route::delete('settings/connect-ai/apps/{client}', [McpConnectionController::class, 'revoke'])->name('connect-ai.apps.revoke');
});

// The rest of stack settings is closed to guests.
Route::middleware(['auth', 'verified', 'has.stack', 'not.guest'])->group(function () {
    Route::redirect('stack-settings', '/stack-settings/ai')->name('stack-settings.index');

    Route::get('stack-settings/ai', [AiSettingsController::class, 'edit'])->name('ai-settings.edit');
    Route::put('stack-settings/ai', [AiSettingsController::class, 'update'])->name('ai-settings.update');

    Route::permanentRedirect('settings/ai', '/stack-settings/ai');

    Route::get('stack-settings/github', [GitHubSettingsController::class, 'edit'])->name('github-settings.edit');
    Route::put('stack-settings/github', [GitHubSettingsController::class, 'update'])->name('github-settings.update');
    Route::delete('stack-settings/github', [GitHubSettingsController::class, 'destroy'])->name('github-settings.destroy');
    Route::post('stack-settings/github/app', [GitHubSettingsController::class, 'startApp'])->name('github-settings.app.start');
    Route::get('stack-settings/github/app/callback', [GitHubSettingsController::class, 'completeApp'])->name('github-settings.app.callback');
    Route::delete('stack-settings/github/app', [GitHubSettingsController::class, 'destroyApp'])->name('github-settings.app.destroy');
    Route::put('stack-settings/github/greptile', [GreptileSettingsController::class, 'update'])->name('greptile-settings.update');
    Route::put('stack-settings/github/greptile/minimum-score', [GreptileSettingsController::class, 'minimumScore'])->name('greptile-settings.minimum-score');
    Route::delete('stack-settings/github/greptile', [GreptileSettingsController::class, 'destroy'])->name('greptile-settings.destroy');

    Route::get('stack-settings/mail', [MailSettingsController::class, 'edit'])->name('mail-settings.edit');
    Route::put('stack-settings/mail', [MailSettingsController::class, 'update'])->name('mail-settings.update');
    Route::delete('stack-settings/mail', [MailSettingsController::class, 'destroy'])->name('mail-settings.destroy');
    Route::post('stack-settings/mail/test', [MailSettingsController::class, 'test'])
        ->middleware('throttle:6,1')
        ->name('mail-settings.test');

    Route::get('stack-settings/export', [ExportController::class, 'index'])->name('exports.index');
    Route::post('stack-settings/export', [ExportController::class, 'storeStack'])
        ->middleware('throttle:6,1')
        ->name('exports.stack.store');
    Route::post('settings/export', [ExportController::class, 'storePersonal'])
        ->middleware('throttle:6,1')
        ->name('exports.personal.store');
    // The link in an export's email: signed, and still only for the person who started it.
    Route::get('exports/{export}/download', [ExportController::class, 'download'])
        ->middleware(['signed', 'throttle:30,1'])
        ->name('exports.download');

    Route::get('stack-settings/repositories', [RepositoryController::class, 'index'])->name('repositories.index');
    Route::post('stack-settings/repositories', [RepositoryController::class, 'store'])->name('repositories.store');
    Route::put('stack-settings/repositories/{repository}', [RepositoryController::class, 'update'])->name('repositories.update');
    Route::delete('stack-settings/repositories/{repository}', [RepositoryController::class, 'destroy'])->name('repositories.destroy');
    Route::post('stack-settings/repositories/{repository}/webhook-secret', [GitHubIssueTriggerController::class, 'rotateSecret'])->name('repositories.webhook-secret.rotate');

    Route::post('stack-settings/github-issue-triggers', [GitHubIssueTriggerController::class, 'store'])->name('github-issue-triggers.store');
    Route::put('stack-settings/github-issue-triggers/{trigger}', [GitHubIssueTriggerController::class, 'update'])->name('github-issue-triggers.update');
    Route::delete('stack-settings/github-issue-triggers/{trigger}', [GitHubIssueTriggerController::class, 'destroy'])->name('github-issue-triggers.destroy');

    Route::post('stack-settings/github-ci-triggers', [GitHubCiTriggerController::class, 'store'])->name('github-ci-triggers.store');
    Route::put('stack-settings/github-ci-triggers/{trigger}', [GitHubCiTriggerController::class, 'update'])->name('github-ci-triggers.update');
    Route::delete('stack-settings/github-ci-triggers/{trigger}', [GitHubCiTriggerController::class, 'destroy'])->name('github-ci-triggers.destroy');

    Route::permanentRedirect('stack-settings/agents', '/agents');

    Route::get('stack-settings/agent-presets', [PersonalityPresetController::class, 'index'])->name('personality-presets.index');
    Route::post('stack-settings/agent-presets', [PersonalityPresetController::class, 'store'])->name('personality-presets.store');
    Route::put('stack-settings/agent-presets/{preset}', [PersonalityPresetController::class, 'update'])->name('personality-presets.update');
    Route::delete('stack-settings/agent-presets/{preset}', [PersonalityPresetController::class, 'destroy'])->name('personality-presets.destroy');

    Route::get('stack-settings/members', [StackController::class, 'members'])->name('members.index');
    Route::put('stack-settings/members/role', [StackController::class, 'updateMemberRole'])->name('members.role.update');
    Route::delete('stack-settings/members', [StackController::class, 'destroyMember'])->name('members.destroy');
    Route::delete('stack-settings/invites/{stackInvite}', [StackController::class, 'destroyInvite'])->name('members.invites.destroy');

    Route::get('stack-settings/routines', [RoutineController::class, 'settings'])->name('routine-settings.edit');
    Route::put('stack-settings/routines', [RoutineController::class, 'updateSettings'])->name('routine-settings.update');

    Route::get('stack-settings/runtimes', [AgentRuntimeController::class, 'index'])->name('runtimes.index');
    Route::post('stack-settings/runtimes/pair', [AgentRuntimeController::class, 'approve'])->name('runtimes.approve');
    Route::post('stack-settings/runtimes/install-token', [AgentRuntimeController::class, 'createInstallToken'])->name('runtimes.install-token');
    Route::post('stack-settings/runtimes/cursor-cloud', [AgentRuntimeController::class, 'storeCursorCloud'])->name('runtimes.cursor-cloud.store');
    Route::post('stack-settings/runtimes/api', [AgentRuntimeController::class, 'storeApi'])->name('runtimes.api.store');
    Route::patch('stack-settings/runtimes/{runtime}', [AgentRuntimeController::class, 'update'])->name('runtimes.update');
    Route::delete('stack-settings/runtimes/{runtime}', [AgentRuntimeController::class, 'destroy'])->name('runtimes.destroy');

    Route::get('stack-settings/connections', [AgentConnectionController::class, 'index'])->name('connections.index');
    Route::post('stack-settings/connections', [AgentConnectionController::class, 'store'])->name('connections.store');
    Route::get('stack-settings/connections/sign-in/callback', [AgentConnectionController::class, 'signInCallback'])->name('connections.oauth.callback');
    Route::get('stack-settings/connections/{connection}/sign-in', [AgentConnectionController::class, 'signIn'])->name('connections.sign-in');
    Route::put('stack-settings/connections/{connection}', [AgentConnectionController::class, 'update'])->name('connections.update');
    Route::delete('stack-settings/connections/{connection}', [AgentConnectionController::class, 'destroy'])->name('connections.destroy');
    Route::post('stack-settings/connections/{connection}/refresh', [AgentConnectionController::class, 'refresh'])->name('connections.refresh');
    Route::put('stack-settings/connections/{connection}/tools', [AgentConnectionController::class, 'updateTool'])->name('connections.tools.update');
    Route::post('stack-settings/connections/{connection}/grants', [AgentConnectionController::class, 'grant'])->name('connections.grants.store');
    Route::delete('stack-settings/connections/{connection}/grants', [AgentConnectionController::class, 'revoke'])->name('connections.grants.destroy');
});

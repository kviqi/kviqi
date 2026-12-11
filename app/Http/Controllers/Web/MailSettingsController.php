<?php

namespace App\Http\Controllers\Web;

use App\Actions\MailSettings\ClearStackMailSettings;
use App\Actions\MailSettings\Data\UpdateStackMailSettingsData;
use App\Actions\MailSettings\GetStackMailSettings;
use App\Actions\MailSettings\SendTestStackMail;
use App\Actions\MailSettings\UpdateStackMailSettings;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Stack outgoing mail settings (Web UI only — passwords and API keys are never exposed or
 * accepted through the REST API or MCP).
 */
class MailSettingsController extends Controller
{
    public function __construct(
        private readonly GetStackMailSettings $getStackMailSettings,
        private readonly UpdateStackMailSettings $updateStackMailSettings,
        private readonly ClearStackMailSettings $clearStackMailSettings,
        private readonly SendTestStackMail $sendTestStackMail,
    ) {}

    /** Render the stack's mail settings. */
    public function edit(Request $request): Response
    {
        Gate::authorize('manage-stack-mail');

        return Inertia::render('stack-settings/mail', [
            'settings' => $this->getStackMailSettings->handle($request->user()),
        ]);
    }

    /** Save the stack's outgoing mail settings. */
    public function update(UpdateStackMailSettingsData $data, Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-mail');

        $this->updateStackMailSettings->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mail settings saved.')]);

        return redirect()->back();
    }

    /** Remove the stack's outgoing mail settings and fall back to the shared sender. */
    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-mail');

        $this->clearStackMailSettings->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Mail settings removed.')]);

        return redirect()->back();
    }

    /** Send a test email to the signed-in admin using the saved mail settings. */
    public function test(Request $request): RedirectResponse
    {
        Gate::authorize('manage-stack-mail');

        $this->sendTestStackMail->handle($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Test email sent to :email.', ['email' => $request->user()->email])]);

        return redirect()->back();
    }
}

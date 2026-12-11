<?php

namespace App\Http\Controllers\Settings;

use App\Actions\NotificationSettings\Data\UpdateNotificationSettingsData;
use App\Actions\NotificationSettings\GetNotificationSettings;
use App\Actions\NotificationSettings\UnsubscribeEmailNotifications;
use App\Actions\NotificationSettings\UpdateNotificationSettings;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingsController extends Controller
{
    public function __construct(
        private readonly GetNotificationSettings $getNotificationSettings,
        private readonly UpdateNotificationSettings $updateNotificationSettings,
        private readonly UnsubscribeEmailNotifications $unsubscribeEmailNotifications,
    ) {}

    /** Render the signed-in person's notification preferences. */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/notifications', [
            'settings' => $this->getNotificationSettings->handle($request->user()),
        ]);
    }

    /** Save the signed-in person's email notification preferences. */
    public function update(UpdateNotificationSettingsData $data, Request $request): RedirectResponse
    {
        $this->updateNotificationSettings->handle($request->user(), $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification settings saved.')]);

        return redirect()->back();
    }

    /** Ask before turning off email notifications from the signed unsubscribe link. */
    public function confirmUnsubscribe(User $user, Request $request): View
    {
        $settings = $this->getNotificationSettings->handle($user);
        $anyEnabled = $settings->email_assigned
            || $settings->email_mentioned
            || $settings->email_replied
            || $settings->email_agent_waiting;

        return view('notifications.email-unsubscribe', [
            'isUnsubscribed' => ! $anyEnabled,
            'unsubscribeUrl' => $request->fullUrl(),
            'settingsUrl' => route('notifications-settings.edit'),
        ]);
    }

    /** Turn off all email notifications for this person from the signed unsubscribe link. */
    public function unsubscribe(User $user): View
    {
        $this->unsubscribeEmailNotifications->handle($user);

        return view('notifications.email-unsubscribe', [
            'isUnsubscribed' => true,
            'unsubscribeUrl' => null,
            'settingsUrl' => route('notifications-settings.edit'),
        ]);
    }
}

<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells someone they were invited to a stack. New people are sent to sign up
 * and people with an account to log in; either way the invite waits for them
 * on the onboarding page.
 */
class StackInviteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $stackName,
        public string $inviterName,
        public CarbonInterface $expiresAt,
        public bool $hasAccount,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = config('app.name');
        [$verb, $routeName] = $this->hasAccount ? ['Log in', 'login'] : ['Sign up', 'register'];

        return (new MailMessage)
            ->subject("Join {$this->stackName} on {$appName}")
            ->line("{$this->inviterName} invited you to join {$this->stackName} on {$appName}.")
            ->line("{$verb} with this email address to accept.")
            ->action($verb, route($routeName))
            ->line("The invite runs out on {$this->expiresAt->toFormattedDayDateString()}.");
    }
}

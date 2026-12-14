<?php

namespace App\Jobs;

use App\Actions\Export\Helpers\BuildExportArchive;
use App\Actions\MailSettings\Helpers\BuildStackMailer;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Enums\ExportScope;
use App\Enums\ExportStatus;
use App\Mail\ExportReadyEmail;
use App\Models\Stack;
use App\Models\StackExport;
use App\Models\StackMailSetting;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Builds one export's zip (`BuildExportArchive`), then emails its download link to the person
 * who started it, through the stack's own mailer or the server's. It claims the export first
 * (`queued` to `building`), so two workers never build it twice. A failure is kept on the export,
 * and emailed too. The export also shows on its settings page, so email is a convenience.
 */
#[Tries(1)]
#[Timeout(self::TIMEOUT_SECONDS)]
class BuildExportJob implements ShouldQueue
{
    use Queueable;

    /**
     * How long building one export may take: a big stack and all its files.
     */
    public const int TIMEOUT_SECONDS = 900;

    /**
     * How long a queue waits before it hands a job that hasn't finished to another worker. It
     * must be longer than any job runs, or an export is built twice; `config/queue.php` uses it.
     */
    public const int RETRY_AFTER_SECONDS = self::TIMEOUT_SECONDS + 60;

    /**
     * How long an export may wait in the queue before it counts as lost (no worker running, or
     * the job gone), so it stops blocking a new one.
     */
    public const int STALE_QUEUED_SECONDS = 3600;

    /**
     * How long a ready export can be downloaded.
     */
    public const int KEEP_DAYS = 7;

    /**
     * What a person is told when building their export failed. The detail goes to the log.
     */
    public const string FAILED_MESSAGE = 'The export could not be built. Please try again, or ask whoever runs your kviqi to check its logs.';

    public function __construct(
        public readonly int $exportId,
    ) {
        $this->onQueue('ai');
    }

    public function handle(BuildExportArchive $buildExportArchive): void
    {
        $claimed = StackExport::query()
            ->withoutGlobalScope('stack')
            ->whereKey($this->exportId)
            ->where('status', ExportStatus::Queued)
            ->update(['status' => ExportStatus::Building, 'updated_at' => now()]);

        if ($claimed === 0) {
            return;
        }

        $export = StackExport::query()->withoutGlobalScope('stack')->findOrFail($this->exportId);
        $built = $buildExportArchive->handle($export);

        $export->update([
            'status' => ExportStatus::Ready,
            'disk' => $built['disk'],
            'path' => $built['path'],
            'size' => $built['size'],
            'counts' => $built['counts'],
            'error' => null,
            'finished_at' => now(),
            'expires_at' => now()->addDays(self::KEEP_DAYS),
        ]);

        $this->notify($export);
    }

    public function failed(?Throwable $exception): void
    {
        $export = StackExport::query()->withoutGlobalScope('stack')->find($this->exportId);

        if ($export === null || ! $export->status->isRunning()) {
            return;
        }

        // The exception's message can name tables, paths or storage details, so it goes to the
        // log only; the person sees a plain message.
        if ($exception !== null) {
            report($exception);
        }

        $export->update([
            'status' => ExportStatus::Failed,
            'error' => self::FAILED_MESSAGE,
            'finished_at' => now(),
            'expires_at' => now()->addDays(self::KEEP_DAYS),
        ]);

        $this->notify($export);
    }

    /**
     * Email the person who started the export how it went. Not being able to send it changes
     * nothing: the export still shows in settings.
     */
    private function notify(StackExport $export): void
    {
        $routineMail = app(RoutineMail::class);
        $user = User::query()->find($export->user_id);
        $setting = $routineMail->stackSetting((int) $export->stack_id);

        if ($user === null || ($setting === null && ! $routineMail->isServerMailerAvailable())) {
            return;
        }

        $mailable = $this->mailable($export, $setting);

        try {
            if ($setting !== null) {
                app(BuildStackMailer::class)->send($setting, $user->email, $mailable);
            } else {
                Mail::to($user->email)->send($mailable);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function mailable(StackExport $export, ?StackMailSetting $setting): ExportReadyEmail
    {
        $isReady = $export->status === ExportStatus::Ready && $export->expires_at !== null;

        return new ExportReadyEmail(
            stackName: (string) (Stack::query()->whereKey($export->stack_id)->value('name') ?? config('app.name')),
            isPersonal: $export->scope === ExportScope::Person,
            downloadUrl: $isReady ? URL::temporarySignedRoute('exports.download', $export->expires_at, ['export' => $export->public_id]) : null,
            expiresOn: $isReady ? $export->expires_at->toFormattedDateString() : null,
            error: $export->error,
            fromAddress: $setting?->from_address,
            fromName: $setting === null ? null : (filled($setting->from_name) ? (string) $setting->from_name : (string) config('mail.from.name')),
        );
    }
}

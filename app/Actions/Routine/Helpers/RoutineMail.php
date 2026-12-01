<?php

namespace App\Actions\Routine\Helpers;

use Illuminate\Validation\ValidationException;

/**
 * Whether this server can send email for routines: it needs a real mailer, so the `log` and
 * `array` mailers count as none. Later each stack may set its own mail account.
 */
class RoutineMail
{
    /**
     * The mailers that send nothing.
     *
     * @var list<string>
     */
    private const array NOT_SENDING = ['log', 'array'];

    public function isAvailable(): bool
    {
        return ! in_array((string) config('mail.default'), self::NOT_SENDING, true);
    }

    /**
     * @throws ValidationException with the plain reason, on the field that asked for email
     */
    public function ensureAvailable(string $field): void
    {
        if (! $this->isAvailable()) {
            throw ValidationException::withMessages([
                $field => ['This kviqi server has no mailer set up, so routines can\'t send email here.'],
            ]);
        }
    }
}

<?php

use App\Actions\MailSettings\ClearStackMailSettings;
use App\Actions\MailSettings\Data\UpdateStackMailSettingsData;
use App\Actions\MailSettings\GetStackMailSettings;
use App\Actions\MailSettings\Helpers\BuildStackMailer;
use App\Actions\MailSettings\Helpers\EnsureSmtpHostAllowed;
use App\Actions\MailSettings\SendTestStackMail;
use App\Actions\MailSettings\UpdateStackMailSettings;
use App\Enums\MailProvider;
use App\Mail\StackMailTest;
use App\Models\StackMailSetting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

function storedMailSecretColumn(int $stackId): ?string
{
    return DB::table('stack_mail_settings')->where('stack_id', $stackId)->value('secret');
}

describe('UpdateStackMailSettings action', function (): void {
    it('stores SMTP settings with an encrypted password and never exposes the secret', function (): void {
        $fixture = stackFixture();

        $result = app(UpdateStackMailSettings::class)->handle(
            $fixture['admin'],
            UpdateStackMailSettingsData::validateAndCreate([
                'provider' => 'smtp',
                'from_address' => 'routines@acme.example',
                'from_name' => 'Acme Bot',
                'host' => 'smtp.example.com',
                'port' => 587,
                'scheme' => 'smtp',
                'username' => 'mailer@acme.example',
                'secret' => 'super-secret-smtp-pass',
            ]),
        );

        expect($result->configured)->toBeTrue()
            ->and($result->is_usable)->toBeTrue()
            ->and($result->provider)->toBe(MailProvider::Smtp)
            ->and($result->from_address)->toBe('routines@acme.example')
            ->and($result->from_name)->toBe('Acme Bot')
            ->and($result->host)->toBe('smtp.example.com')
            ->and($result->port)->toBe(587)
            ->and($result->has_secret)->toBeTrue()
            ->and($result->secret_unreadable)->toBeFalse()
            ->and($result->toArray())->not->toHaveKey('secret')
            ->and(json_encode($result))->not->toContain('super-secret-smtp-pass');

        $raw = storedMailSecretColumn($fixture['stack']->id);
        expect($raw)->not->toContain('super-secret-smtp-pass')
            ->and(Crypt::decryptString($raw))->toBe('super-secret-smtp-pass');

        $model = StackMailSetting::query()->where('stack_id', $fixture['stack']->id)->sole();
        expect($model->toArray())->not->toHaveKey('secret');
    });

    it('keeps the saved secret when updating other fields for the same provider and resets verification on changes', function (): void {
        $fixture = stackFixture();
        StackMailSetting::factory()->verified()->create([
            'stack_id' => $fixture['stack']->id,
            'secret' => 'original-smtp-password',
        ]);

        $updated = app(UpdateStackMailSettings::class)->handle(
            $fixture['admin'],
            UpdateStackMailSettingsData::validateAndCreate([
                'provider' => 'smtp',
                'from_address' => 'routines@acme.example',
                'from_name' => 'Updated Name',
                'host' => 'smtp.example.com',
                'port' => 465,
                'scheme' => 'smtps',
                'username' => 'mailer@acme.example',
                'secret' => '',
            ]),
        );

        $stored = StackMailSetting::query()->where('stack_id', $fixture['stack']->id)->sole();
        expect($updated->has_secret)->toBeTrue()
            ->and($updated->verified_at)->toBeNull()
            ->and($stored->secret)->toBe('original-smtp-password')
            ->and($stored->port)->toBe(465);
    });

    it('stores Resend settings encrypted and clears stale SMTP columns', function (): void {
        $fixture = stackFixture();
        StackMailSetting::factory()->create(['stack_id' => $fixture['stack']->id]);

        $result = app(UpdateStackMailSettings::class)->handle(
            $fixture['admin'],
            UpdateStackMailSettingsData::validateAndCreate([
                'provider' => 'resend',
                'from_address' => 'routines@acme.example',
                'from_name' => 'Acme',
                'secret' => 're_live_secret_123',
            ]),
        );

        $stored = StackMailSetting::query()->where('stack_id', $fixture['stack']->id)->sole();
        expect($result->provider)->toBe(MailProvider::Resend)
            ->and($result->is_usable)->toBeTrue()
            ->and($result->host)->toBeNull()
            ->and($result->port)->toBeNull()
            ->and($result->username)->toBeNull()
            ->and($stored->secret)->toBe('re_live_secret_123');
    });

    it('requires a Resend API key when creating or switching from SMTP to Resend', function (): void {
        $fixture = stackFixture();
        StackMailSetting::factory()->create(['stack_id' => $fixture['stack']->id]);

        expectValidationError(
            fn () => app(UpdateStackMailSettings::class)->handle(
                $fixture['admin'],
                UpdateStackMailSettingsData::validateAndCreate([
                    'provider' => 'resend',
                    'from_address' => 'routines@acme.example',
                    'secret' => null,
                ]),
            ),
            'secret',
        );
    });

    it('blocks local and private SMTP hosts by default and allows them when opted in', function (string $host): void {
        config(['mail.allow_private_smtp_hosts' => false]);
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateStackMailSettings::class)->handle(
                $fixture['admin'],
                UpdateStackMailSettingsData::validateAndCreate([
                    'provider' => 'smtp',
                    'from_address' => 'routines@acme.example',
                    'host' => $host,
                    'port' => 587,
                ]),
            ),
            'host',
        );

        config(['mail.allow_private_smtp_hosts' => true]);

        $result = app(UpdateStackMailSettings::class)->handle(
            $fixture['admin'],
            UpdateStackMailSettingsData::validateAndCreate([
                'provider' => 'smtp',
                'from_address' => 'routines@acme.example',
                'host' => $host,
                'port' => 587,
            ]),
        );

        expect($result->host)->toBe($host);
    })->with([
        'ipv4 loopback' => '127.0.0.1',
        'ipv6 loopback' => '::1',
        'rfc1918' => '10.0.0.5',
        'link-local metadata' => '169.254.169.254',
        'localhost' => 'localhost',
    ]);

    it('rejects malformed SMTP hosts containing schemes or paths', function (string $host): void {
        $fixture = stackFixture();

        expectValidationError(
            fn () => app(UpdateStackMailSettings::class)->handle(
                $fixture['admin'],
                UpdateStackMailSettingsData::validateAndCreate([
                    'provider' => 'smtp',
                    'from_address' => 'routines@acme.example',
                    'host' => $host,
                    'port' => 587,
                ]),
            ),
            'host',
        );
    })->with([
        'with scheme' => 'smtp://smtp.example.com',
        'with path' => 'smtp.example.com/relay',
        'with whitespace' => 'smtp.example.com extra',
    ]);
});

describe('ClearStackMailSettings and GetStackMailSettings', function (): void {
    it('clears the stack settings without affecting other stacks', function (): void {
        $fixture = stackFixture();
        $other = stackFixture();
        StackMailSetting::factory()->create(['stack_id' => $fixture['stack']->id]);
        StackMailSetting::factory()->resend()->create(['stack_id' => $other['stack']->id]);

        $cleared = app(ClearStackMailSettings::class)->handle($fixture['admin']);

        expect($cleared->configured)->toBeFalse()
            ->and($cleared->is_usable)->toBeFalse()
            ->and(StackMailSetting::query()->where('stack_id', $fixture['stack']->id)->exists())->toBeFalse()
            ->and(StackMailSetting::query()->where('stack_id', $other['stack']->id)->exists())->toBeTrue();
    });

    it('reports an unreadable encrypted secret safely', function (): void {
        $fixture = stackFixture();
        StackMailSetting::factory()->resend()->create(['stack_id' => $fixture['stack']->id]);
        DB::table('stack_mail_settings')->where('stack_id', $fixture['stack']->id)->update(['secret' => 'not-encrypted']);

        $result = app(GetStackMailSettings::class)->handle($fixture['admin']);

        expect($result->configured)->toBeTrue()
            ->and($result->has_secret)->toBeFalse()
            ->and($result->secret_unreadable)->toBeTrue()
            ->and($result->is_usable)->toBeFalse();
    });

    it('restricts manage-stack-mail to stack admins', function (): void {
        $fixture = stackFixture();

        expect(Gate::forUser($fixture['admin'])->allows('manage-stack-mail'))->toBeTrue()
            ->and(Gate::forUser($fixture['member'])->allows('manage-stack-mail'))->toBeFalse();
    });
});

describe('SendTestStackMail and BuildStackMailer', function (): void {
    it('sends a test email to the admin and marks the settings verified', function (): void {
        Mail::fake();
        $this->freezeSecond();
        $fixture = stackFixture();
        StackMailSetting::factory()->create([
            'stack_id' => $fixture['stack']->id,
            'from_address' => 'routines@acme.example',
            'from_name' => 'Acme Mail',
        ]);

        $result = app(SendTestStackMail::class)->handle($fixture['admin']);

        expect($result->verified_at)->toBe(now()->toIso8601String());

        Mail::assertSent(StackMailTest::class, function (StackMailTest $mail) use ($fixture): bool {
            return $mail->hasTo($fixture['admin']->email)
                && $mail->hasFrom('routines@acme.example', 'Acme Mail');
        });
    });

    it('redacts the saved secret if sending the test email fails', function (): void {
        $fixture = stackFixture();
        StackMailSetting::factory()->resend()->create([
            'stack_id' => $fixture['stack']->id,
            'secret' => 're_super_secret_token',
        ]);

        app()->instance(BuildStackMailer::class, new class(app(EnsureSmtpHostAllowed::class)) extends BuildStackMailer
        {
            public function send(StackMailSetting $setting, string|array $to, Mailable $mailable): void
            {
                throw new RuntimeException('Auth failed for key re_super_secret_token');
            }
        });

        try {
            app(SendTestStackMail::class)->handle($fixture['admin']);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            $message = $exception->errors()['test'][0] ?? '';
            expect($message)->toContain('[redacted]')
                ->not->toContain('re_super_secret_token');
        }
    });

    it('builds isolated SMTP and Resend mailers without mutating global mail config', function (): void {
        config(['mail.default' => 'log']);
        $builder = app(BuildStackMailer::class);

        $smtpSetting = StackMailSetting::factory()->make([
            'provider' => MailProvider::Smtp,
            'host' => 'smtp.example.com',
            'port' => 587,
            'scheme' => 'smtp',
            'username' => 'user',
            'secret' => 'pass',
        ]);
        $resendSetting = StackMailSetting::factory()->resend()->make(['secret' => 're_test_123']);

        expect($builder->mailerConfig($smtpSetting))->toMatchArray([
            'transport' => 'smtp',
            'host' => 'smtp.example.com',
            'port' => 587,
            'scheme' => 'smtp',
            'username' => 'user',
            'password' => 'pass',
        ]);
        expect($builder->mailerConfig($resendSetting))->toBe([
            'transport' => 'resend',
            'key' => 're_test_123',
        ]);
        expect($builder->build($smtpSetting))->toBeInstanceOf(Mailer::class)
            ->and($builder->build($resendSetting))->toBeInstanceOf(Mailer::class)
            ->and(config('mail.default'))->toBe('log');
    });
});

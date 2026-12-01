<?php

use App\Actions\Routine\CreateRoutine;
use App\Actions\Routine\Data\CreateRoutineData;
use App\Actions\Routine\Data\RoutineRunData;
use App\Actions\Routine\GetRoutineSettings;
use App\Actions\Routine\Helpers\RoutineMail;
use App\Actions\Routine\ListRoutineRuns;
use App\Actions\Routine\RunRoutineNow;
use App\Enums\AgentRunStatus;
use App\Enums\RoutineEmailSource;
use App\Enums\RoutineEmailState;
use App\Enums\RoutineEmailStatus;
use App\Jobs\SendRoutineEmail;
use App\Mail\RoutineEmail;
use App\Models\AiRoutine;
use App\Models\AiRoutineEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/**
 * The routine fixture's input for a new routine of Frank's, with these fields.
 *
 * @param  array<string, mixed>  $fixture
 * @param  array<string, mixed>  $overrides
 */
function emailRoutineInput(array $fixture, array $overrides = []): CreateRoutineData
{
    return CreateRoutineData::validateAndCreate([
        'agent_public_id' => $fixture['agent']->public_id,
        'name' => 'Invoices',
        'instructions' => 'Check the invoices.',
        'schedule' => ['frequency' => 'daily', 'time' => '08:00', 'timezone' => 'UTC'],
        ...$overrides,
    ]);
}

/**
 * Report the fixture's claimed routine run as finished.
 *
 * @param  array<string, mixed>  $fixture
 */
function finishRoutineRun(array $fixture, AgentRunStatus $state, string $summary = 'All invoices are fine.'): void
{
    $attempt = syncAgentRuntime($fixture)->claims[0]->attempt;
    syncAgentRuntime($fixture, attempts: [['attempt' => $attempt, 'state' => $state->value, 'summary' => $summary]]);
}

beforeEach(function (): void {
    config(['mail.default' => 'smtp']);
});

describe('whether routines can send email', function (): void {
    it('needs a real mailer: log and array count as none', function (string $mailer, bool $available): void {
        config(['mail.default' => $mailer]);
        $fixture = routineFixture();

        expect(app(RoutineMail::class)->isAvailable())->toBe($available);
        expect(app(GetRoutineSettings::class)->handle($fixture['user'])->email_available)->toBe($available);
    })->with([
        'smtp' => ['smtp', true],
        'resend' => ['resend', true],
        'log' => ['log', false],
        'array' => ['array', false],
    ]);

    it('refuses email delivery and the Email action without a mailer', function (): void {
        config(['mail.default' => 'log']);
        $fixture = routineFixture();

        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['user'], emailRoutineInput($fixture, [
            'delivery' => ['kind' => 'email', 'addresses' => ['me@example.com']],
        ])), 'delivery.kind');
        expectValidationError(fn () => app(CreateRoutine::class)->handle($fixture['user'], emailRoutineInput($fixture, [
            'permissions' => ['email' => 'ask_first'],
        ])), 'permissions.email');
    });
});

describe('creating a routine with email', function (): void {
    it('keeps addresses and allowed recipients in lower case', function (): void {
        $fixture = routineFixture();

        $routine = app(CreateRoutine::class)->handle($fixture['user'], emailRoutineInput($fixture, [
            'delivery' => ['kind' => 'email', 'addresses' => ['Me@Example.com']],
            'permissions' => ['email' => 'do_it'],
            'allowed_recipients' => ['@Supplier.dk', 'Boss@Acme.dk'],
        ]));

        expect($routine->delivery->addresses)->toBe(['me@example.com']);
        expect($routine->allowed_recipients)->toBe(['@supplier.dk', 'boss@acme.dk']);
        expect($routine->delivery_target_name)->toBe('me@example.com');
    });

    it('rejects addresses and allowed recipients that are neither an address nor a domain', function (array $input, string $error): void {
        $fixture = routineFixture();

        expectValidationError(fn () => emailRoutineInput($fixture, $input), $error);
    })->with([
        'no addresses' => [['delivery' => ['kind' => 'email', 'addresses' => []]], 'delivery.addresses'],
        'not an address' => [['delivery' => ['kind' => 'email', 'addresses' => ['nope']]], 'delivery.addresses.0'],
        'not a domain' => [['allowed_recipients' => ['supplier']], 'allowed_recipients.0'],
    ]);
});

describe('delivering the answer by email', function (): void {
    it('emails a successful run\'s answer to the addresses, records it and keeps it in the owner\'s inbox', function (): void {
        Mail::fake();
        $fixture = routineFixture(['name' => 'Invoices', 'delivery' => ['kind' => 'email', 'addresses' => ['anna@example.com'], 'conversation' => null, 'task' => null]]);

        finishRoutineRun($fixture, AgentRunStatus::Succeeded, 'All **invoices** are fine.');

        $run = routineRuns($fixture['routine'])->sole();
        $email = AiRoutineEmail::query()->where('run_id', $run->id)->sole();
        expect($run->conversation_id)->not->toBeNull();
        expect($email->source)->toBe(RoutineEmailSource::Delivery);
        expect($email->to)->toBe(['anna@example.com']);
        expect($email->subject)->toBe('Invoices');
        expect($email->body)->toBeNull();
        expect($email->status)->toBe(RoutineEmailStatus::Sent);
        expect($email->sent_at)->not->toBeNull();

        Mail::assertSent(RoutineEmail::class, function (RoutineEmail $mail) use ($fixture): bool {
            $mail->assertSeeInHtml('<strong>invoices</strong>', false);
            $mail->assertSeeInHtml('Sent by agent Frank for '.$fixture['user']->name.', from the routine Invoices on kviqi.');
            $mail->assertDontSeeInHtml('Pause this routine');

            return $mail->hasTo('anna@example.com') && $mail->hasReplyTo($fixture['user']->email, $fixture['user']->name) && $mail->hasSubject('Invoices');
        });
    });

    it('sends nothing when the run fails', function (): void {
        Mail::fake();
        $fixture = routineFixture(['delivery' => ['kind' => 'email', 'addresses' => ['anna@example.com'], 'conversation' => null, 'task' => null]]);

        finishRoutineRun($fixture, AgentRunStatus::Failed);

        expect(AiRoutineEmail::query()->where('routine_id', $fixture['routine']->id)->exists())->toBeFalse();
        Mail::assertNothingSent();
    });

    it('queues the email on the ai queue', function (): void {
        Queue::fake();
        $fixture = routineFixture(['delivery' => ['kind' => 'email', 'addresses' => ['anna@example.com'], 'conversation' => null, 'task' => null]]);

        finishRoutineRun($fixture, AgentRunStatus::Succeeded);

        Queue::assertPushedOn('ai', SendRoutineEmail::class);
        expect(AiRoutineEmail::query()->where('routine_id', $fixture['routine']->id)->sole()->status)->toBe(RoutineEmailStatus::Queued);
    });

    it('gives an email to the owner alone a signed link to pause the routine', function (): void {
        Mail::fake();
        $fixture = routineFixture();
        $fixture['routine']->update(['delivery' => ['kind' => 'email', 'addresses' => [mb_strtoupper($fixture['user']->email)], 'conversation' => null, 'task' => null]]);

        finishRoutineRun($fixture, AgentRunStatus::Succeeded);

        Mail::assertSent(RoutineEmail::class, function (RoutineEmail $mail) use ($fixture): bool {
            $mail->assertSeeInHtml('Pause this routine');

            return str_contains((string) $mail->pauseUrl, '/routines/'.$fixture['routine']->public_id.'/email-pause')
                && str_contains((string) $mail->pauseUrl, 'signature=');
        });
    });

    it('fails the email with a plain reason when the mailer is gone by the time it sends', function (): void {
        Mail::fake();
        $fixture = routineFixture();
        $email = AiRoutineEmail::factory()->create(['routine_id' => $fixture['routine']->id]);
        config(['mail.default' => 'log']);

        app()->call([new SendRoutineEmail($email->id), 'handle']);

        expect($email->fresh()->status)->toBe(RoutineEmailStatus::Failed);
        expect($email->fresh()->error)->toBe('This kviqi server has no mailer set up, so the email wasn\'t sent.');
        Mail::assertNothingSent();
    });

    it('never sends an email twice', function (): void {
        Mail::fake();
        $fixture = routineFixture();
        $email = AiRoutineEmail::factory()->create(['routine_id' => $fixture['routine']->id]);

        app()->call([new SendRoutineEmail($email->id), 'handle']);
        app()->call([new SendRoutineEmail($email->id), 'handle']);

        Mail::assertSentCount(1);
        expect($email->fresh()->status)->toBe(RoutineEmailStatus::Sent);
    });

    it('puts an email that failed to send back in the queue for its retry', function (): void {
        $fixture = routineFixture();
        $email = AiRoutineEmail::factory()->create(['routine_id' => $fixture['routine']->id]);
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('Connection refused'));

        expect(fn () => app()->call([new SendRoutineEmail($email->id), 'handle']))->toThrow(RuntimeException::class);

        expect($email->fresh()->status)->toBe(RoutineEmailStatus::Queued);
    });

    it('records a failed email with the reason', function (): void {
        $fixture = routineFixture();
        $email = AiRoutineEmail::factory()->create(['routine_id' => $fixture['routine']->id]);

        (new SendRoutineEmail($email->id))->failed(new RuntimeException('Mailbox full'));

        expect($email->fresh()->status)->toBe(RoutineEmailStatus::Failed);
        expect($email->fresh()->error)->toBe('Mailbox full');
    });

    it('shows a run\'s emails in its history, with the body for the owner only', function (): void {
        Mail::fake();
        $fixture = routineFixture(['delivery' => ['kind' => 'email', 'addresses' => ['anna@example.com'], 'conversation' => null, 'task' => null]]);
        finishRoutineRun($fixture, AgentRunStatus::Succeeded, 'All fine.');

        $ownerView = app(ListRoutineRuns::class)->handle($fixture['user'], $fixture['routine'])->runs[0]->emails;
        $admin = taskActorForStack($fixture['stack']);
        $adminView = app(ListRoutineRuns::class)->handle($admin, AiRoutine::query()->findOrFail($fixture['routine']->id))->runs[0]->emails;

        expect($ownerView)->toHaveCount(1);
        expect($ownerView[0]->to)->toBe(['anna@example.com']);
        expect($ownerView[0]->status)->toBe(RoutineEmailState::Sent);
        expect($ownerView[0]->body)->toBe('All fine.');
        expect($adminView[0]->body)->toBeNull();
    });

    it('lists at most 10 of a run\'s emails, with how many there are', function (): void {
        $fixture = routineFixture();
        app(RunRoutineNow::class)->handle($fixture['user'], $fixture['routine']);
        $run = routineRuns($fixture['routine'])->sole();
        AiRoutineEmail::factory()->count(12)->create(['routine_id' => $fixture['routine']->id, 'run_id' => $run->id, 'source' => RoutineEmailSource::SendEmail]);

        $entry = app(ListRoutineRuns::class)->handle($fixture['user'], $fixture['routine'])->runs[0];

        expect($entry->emails)->toHaveCount(RoutineRunData::MAX_EMAILS);
        expect($entry->email_count)->toBe(12);
    });
});

describe('rendering an email', function (): void {
    it('strips raw HTML and unsafe links from the Markdown', function (): void {
        $html = RoutineEmail::renderMarkdown("Hello <script>alert(1)</script> <b>there</b>\n\n[click](javascript:alert(1))");

        expect($html)->not->toContain('<script>')->not->toContain('<b>')->not->toContain('javascript:');
        expect($html)->toContain('Hello');
    });
});

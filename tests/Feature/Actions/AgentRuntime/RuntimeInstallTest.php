<?php

use App\Actions\AgentRuntime\BuildRuntimeInstallScript;
use App\Actions\AgentRuntime\BuildWindowsInstallScript;
use App\Actions\AgentRuntime\CreateInstallToken;
use App\Actions\AgentRuntime\Data\PollPairingData;
use App\Actions\AgentRuntime\ListRuntimeDownloads;
use App\Actions\AgentRuntime\PollPairing;
use App\Models\AiRuntime;
use App\Models\Stack;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

describe('install tokens', function (): void {
    it('pairs a machine under its own name, owned by the person who made the token', function (): void {
        $user = User::factory()->create(['stack_id' => Stack::factory()->create()->id]);
        $install = app(CreateInstallToken::class)->handle($user);

        $status = app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $install->token, 'name' => 'build-server']));

        $runtime = AiRuntime::where('public_id', $status->runtime_public_id)->firstOrFail();
        expect($status->approved)->toBeTrue()
            ->and($runtime->owner_user_id)->toBe($user->id)
            ->and($runtime->stack_id)->toBe($user->stack_id)
            ->and($runtime->name)->toBe('build-server');
    });

    it('works only once', function (): void {
        $install = app(CreateInstallToken::class)->handle(User::factory()->create());
        $redeem = fn () => app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $install->token, 'name' => 'Laptop']));

        $redeem();

        expectValidationError($redeem, 'device_code');
    });

    it('stops working after 10 minutes', function (): void {
        Date::setTestNow(CarbonImmutable::parse('2026-11-17 12:00:00'));
        $install = app(CreateInstallToken::class)->handle(User::factory()->create());

        Date::setTestNow(CarbonImmutable::parse('2026-11-17 12:11:00'));

        expectValidationError(
            fn () => app(PollPairing::class)->handle(PollPairingData::from(['device_code' => $install->token, 'name' => 'Laptop'])),
            'device_code',
        );

        Date::setTestNow();
    });
});

describe('downloads', function (): void {
    it('installs from the releases, checks the checksum and pairs with this server', function (): void {
        config(['services.kviqi_releases.url' => 'https://downloads.example/latest/']);

        $script = app(BuildRuntimeInstallScript::class)->handle('https://kviqi.example');

        expect($script)->toStartWith('#!/bin/sh')
            ->toContain('releases="${KVIQI_RELEASES_URL:-https://downloads.example/latest}"')
            ->toContain('does not match its checksum')
            ->toContain('"$dir/kviqi" setup --server "$server" --token "$token" "$@"')
            ->toContain('server="https://kviqi.example"');
    });

    it('links each system to its build in the releases', function (): void {
        config(['services.kviqi_releases.url' => 'https://downloads.example/latest']);

        $urls = array_column(app(ListRuntimeDownloads::class)->handle(), 'url', 'label');

        expect($urls['macOS, Apple silicon'])->toBe('https://downloads.example/latest/kviqi-aarch64-apple-darwin.tar.gz')
            ->and($urls['Linux, x86_64'])->toBe('https://downloads.example/latest/kviqi-x86_64-unknown-linux-musl.tar.gz')
            ->and($urls['Windows, x64 and Arm'])->toBe('https://downloads.example/latest/kviqi-x86_64-pc-windows-msvc.zip');
    });

    it('installs on Windows from the releases, checks the checksum and pairs with this server', function (): void {
        config(['services.kviqi_releases.url' => 'https://downloads.example/latest/']);

        $script = app(BuildWindowsInstallScript::class)->handle('https://kviqi.example');

        expect($script)->toContain("\$server = 'https://kviqi.example'")
            ->toContain("else { 'https://downloads.example/latest' }")
            ->toContain("\$file = 'kviqi-x86_64-pc-windows-msvc.zip'")
            ->toContain('Get-FileHash')
            ->toContain('& $exe setup --server $server --token $token @setupArgs')
            ->toContain('Remove-Item Env:KVIQI_TOKEN');
    });

    it('lists only the systems the release workflow builds', function (): void {
        $workflow = file_get_contents(base_path('.github/workflows/release-runtime.yml'));

        foreach (array_keys(ListRuntimeDownloads::TARGETS) as $target) {
            expect($workflow)->toContain($target);
        }
    });
});

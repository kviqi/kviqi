<?php

use Illuminate\Http\Request;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('/_test/trusted-proxy', static fn (Request $request) => response()->json([
        'ip' => $request->ip(),
        'secure' => $request->isSecure(),
    ]));
});

afterEach(function (): void {
    config(['trustedproxy.proxies' => null]);
    Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
});

it('ignores forwarded headers when no trusted proxies are configured', function (): void {
    config(['trustedproxy.proxies' => null]);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.5',
            'X-Forwarded-Proto' => 'https',
        ])
        ->getJson('/_test/trusted-proxy')
        ->assertOk()
        ->assertExactJson([
            'ip' => '127.0.0.1',
            'secure' => false,
        ]);
});

it('resolves the visitor IP and HTTPS scheme from a trusted local proxy', function (string $proxyAddress): void {
    config(['trustedproxy.proxies' => '127.0.0.1, ::1']);

    $this->withServerVariables(['REMOTE_ADDR' => $proxyAddress])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.5',
            'X-Forwarded-Proto' => 'https',
        ])
        ->getJson('/_test/trusted-proxy')
        ->assertOk()
        ->assertExactJson([
            'ip' => '203.0.113.5',
            'secure' => true,
        ]);
})->with(['127.0.0.1', '::1']);

it('uses the rightmost untrusted IP when a client sends a spoofed X-Forwarded-For header', function (): void {
    config(['trustedproxy.proxies' => '127.0.0.1, ::1']);

    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders([
            'X-Forwarded-For' => '198.51.100.1, 203.0.113.5, 127.0.0.1',
            'X-Forwarded-Proto' => 'https',
        ])
        ->getJson('/_test/trusted-proxy')
        ->assertOk()
        ->assertExactJson([
            'ip' => '203.0.113.5',
            'secure' => true,
        ]);
});

it('ignores forwarded headers when the request does not come from a trusted proxy', function (): void {
    config(['trustedproxy.proxies' => '127.0.0.1, ::1']);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.5',
            'X-Forwarded-Proto' => 'https',
        ])
        ->getJson('/_test/trusted-proxy')
        ->assertOk()
        ->assertExactJson([
            'ip' => '198.51.100.99',
            'secure' => false,
        ]);
});

it('trusts any proxy when configured with a wildcard', function (): void {
    config(['trustedproxy.proxies' => '*']);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.25'])
        ->withHeaders([
            'X-Forwarded-For' => '203.0.113.42',
            'X-Forwarded-Proto' => 'https',
        ])
        ->getJson('/_test/trusted-proxy')
        ->assertOk()
        ->assertExactJson([
            'ip' => '203.0.113.42',
            'secure' => true,
        ]);
});

it('reads TRUSTED_PROXIES as the string the middleware splits, or null when empty', function (?string $envValue, ?string $expected): void {
    $repository = Env::getRepository();

    if ($repository->get('TRUSTED_PROXIES') !== null) {
        $this->markTestSkipped('TRUSTED_PROXIES is set outside the test, and the env repository will not overwrite it.');
    }

    try {
        if ($envValue !== null) {
            expect($repository->set('TRUSTED_PROXIES', $envValue))->toBeTrue();
        }

        /** @var array{proxies: mixed} $loaded */
        $loaded = require config_path('trustedproxy.php');

        expect($loaded['proxies'])->toBe($expected);
    } finally {
        $repository->clear('TRUSTED_PROXIES');
    }
})->with([
    'unset' => [null, null],
    'empty' => ['', null],
    'whitespace only' => ['   ', null],
    'wildcard' => ['*', '*'],
    'comma-separated list' => [' 127.0.0.1, ::1 ', '127.0.0.1, ::1'],
]);

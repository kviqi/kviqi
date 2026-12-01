---
name: testing-conventions
description: "Project-specific testing conventions: action tests only, never RefreshDatabase, Spatie Data validation testing. Activate whenever writing, editing, or reviewing any test. Complements the generic pest-testing skill (Pest 4 syntax reference)."
---

# Testing Conventions (project-specific)

This project uses **Pest PHP** for all tests. For generic Pest 4 syntax (datasets, browser tests, arch tests), see the `pest-testing` skill — the rules below are this project's conventions and win on any conflict.

## Creating tests

```bash
php artisan make:test FeatureName          # feature test (default)
php artisan make:test UnitName --unit      # unit test
```

Always run tests with:

```bash
APP_ENV=testing php artisan test <path>
```

## Key rules

- **Never** use `RefreshDatabase`, `DatabaseMigrations`, `migrate:fresh`, or any refresh/fresh equivalent — follow existing project test setup for database state
- Use factories for all model creation: `User::factory()->create()`
- Check factory states before manually setting attributes
- `Http::fake()` before any test that touches external HTTP
- `AiFake::fake()` before any test that calls AI

## Test the action, never the route

All business behaviour is tested on the **action class** — never through HTTP routes or controllers (see `.cursor/agents/tester-agent.md`). Action tests live in `tests/Feature/Actions/{Domain}/{ActionName}Test.php`.

```php
use App\Actions\User\CreateUser;
use App\Actions\User\Data\CreateUserData;
use App\Models\User;

it('creates a user and returns its Data object', function () {
    $data = CreateUserData::from(['name' => 'Jane', 'email' => 'jane@example.com']);

    $result = app(CreateUser::class)->handle($data);

    expect($result->email)->toBe('jane@example.com');
    expect(User::query()->where('email', 'jane@example.com')->exists())->toBeTrue();
});
```

## Pest syntax

```php
describe('CreateUser action', function () {
    it('creates a user with the given email', function () {
        // arrange / act / assert
    });

    it('throws when email is already taken', function () {
        // ...
    });
});

// Datasets
it('validates required fields', function (string $field) {
    // ...
})->with(['name', 'email', 'password']);

// Performance group
it('processes a large dataset within memory limits', function () {
    // ...
})->group('performance');
```

## HTTP-layer tests — rare, architect-approved exception only

MCP tools are the standing exception: test them through their server in `tests/Feature/Mcp/` (`PersonalServer::actingAs($user)->tool(...)`), with no BLOCKER needed. See the `mcp-tools` skill.

HTTP-layer tests are **only** for transport concerns that cannot exist at the action level (middleware ordering, Sanctum token issuance, route model binding edge cases, CSRF). Never add one without surfacing a BLOCKER first. When one is approved, Sanctum patterns:

```php
use Laravel\Sanctum\Sanctum;

// Authenticated
Sanctum::actingAs(User::factory()->create());
$this->getJson('/api/v1/resource')->assertOk();

// Unauthenticated
$this->getJson('/api/v1/resource')->assertUnauthorized();

// Forbidden
Sanctum::actingAs(User::factory()->create()); // user without required permission
$this->deleteJson('/api/v1/resource/1')->assertForbidden();
```

## What every action test must cover

| Scenario | Assertion |
|---|---|
| Happy path | Resulting DB state + the returned `Data` object |
| Each guard clause | Action throws or short-circuits (auth, ownership, state precondition) |
| Validation failure | `Data::from($invalid)->validate()` throws `ValidationException` with expected keys |
| Side effects | `Event::fake()` / `Queue::fake()` / `Notification::fake()` assertions |
| Idempotency | Calling twice with same input does not double-write |

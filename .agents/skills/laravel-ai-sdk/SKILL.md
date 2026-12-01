---
name: laravel-ai-sdk
description: "Conventions for using laravel/ai (the first-party Laravel 13 AI SDK) in this project."
---

# Laravel AI SDK

This project uses `laravel/ai` (the first-party Laravel 13 AI SDK — see laravel.com/docs/13.x/ai-sdk) for all AI functionality. **Never** use raw provider SDKs or direct HTTP calls to AI providers.

## Creating agents

```bash
php artisan make:agent MyAgent --no-interaction
```

Agents live in `app/Ai/Agents/`. The package requires its config published and migrations run (`agent_conversations`, `agent_conversation_messages`) — migrations are a human checkpoint.

## Basic usage

```php
use Laravel\AI\Agent;
use Laravel\AI\Attributes\Model;

#[Model('claude-sonnet-4-6')]
class SummariseNotes extends Agent
{
    public function handle(string $notes): string
    {
        return $this->ask("Summarise these notes concisely:\n\n{$notes}");
    }
}
```

## Configuration

- API keys go in `config/ai.php` — never hardcode, never read directly from env outside config files
- Operator-controlled keys: `config('ai.key')`
- User-configurable keys: stored in the database with the `encrypted` cast

## Performance rule — never block the web request

Any AI call expected to take longer than ~1s **must** be dispatched as a queued job.

```php
// Wrong — synchronous in a controller method
public function summarise(Relationship $relationship): JsonResponse
{
    $summary = (new SummariseNotes)->handle($relationship->notes); // blocks
    return response()->json(['summary' => $summary]);
}

// Correct — dispatch to queue
public function summarise(Relationship $relationship): Response
{
    SummariseNotesJob::dispatch($relationship)->onQueue('ai');
    return response()->noContent();
}
```

## Testing

Always use `AiFake` in tests — no real API calls allowed.

```php
use Laravel\AI\Fakes\AiFake;

beforeEach(function () {
    AiFake::fake();
});

it('dispatches the summarise job', function () {
    // ... trigger the feature
    AiFake::assertCalled(SummariseNotes::class);
});
```

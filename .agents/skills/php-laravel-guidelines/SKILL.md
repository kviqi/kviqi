---
name: php-laravel-guidelines
description: "Quick-reference PHP and Laravel coding conventions for this project."
---

# PHP & Laravel Conventions

## PHP rules

- **PHP 8.5** — typed properties, readonly, enums, first-class callable syntax, property hooks
- Always use curly braces for control structures, even single-line bodies
- Explicit return type on every method and function
- Constructor property promotion in `__construct()`
- No empty zero-parameter constructors unless private

## Actions

- Actions own business logic — single responsibility, named for what they do (`CreateUser`, `SendWelcomeEmail`)
- Controllers orchestrate only: call action → return response
- Constructor injection in actions; method injection in controllers; never `app()->make()`
- **Never call `Auth::user()` inside actions** — inject the authenticated user as a parameter

## Validation — Spatie Data classes (not Form Requests)

- Validation lives on the input `Data` class (`rules()`) in `app/Actions/{Domain}/Data/` — never inline in controllers, never a parallel `FormRequest`
- `bail` on rules where early failure saves unnecessary DB queries
- `nullable` on optional fields
- `Rule::unique()->ignore($id)` on update Data classes
- Validate arrays with wildcards: `'items.*.id' => 'required|integer|exists:products,id'`

## Controllers

- **No single-action / `__invoke` controllers** — one controller per domain, split by transport (`Http/Controllers/Web/`, `Http/Controllers/Api/`)
- Resource controllers via `php artisan make:controller --api`
- Return `Data` objects (or collections) — never models, raw arrays, or `JsonResource`
- 204 via `response()->noContent()`

## Models

- Relationship methods always have explicit return types
- `$guarded = []` is allowed; when adding new columns, the response must include a commentary recommendation on whether each attribute should be guarded
- `casts()` method (not `$casts` property) to enforce types
- `$attributes` for app-level defaults

## Enums

- PHP Enums for all fixed value sets — no magic strings
- Case names are TitleCase: `OrderStatus::Pending`, not `ORDER_STATUS_PENDING`

## PHPDoc

- PHPDoc blocks over inline comments
- `@param` / `@return` where types alone aren't expressive enough
- Array shape annotations where useful: `@return array{id: int, name: string}`
- Imported short class names — `use ...;` rather than FQCN in docblocks

## Eloquent

- Prefer relationships over raw queries; `Model::query()` over `DB::`
- Always eager load: `->with('relation')` before iterating with relationship access
- `->withCount()`, `->withSum()` etc. for aggregates — never load rows just to count
- `->loadMissing()` for conditional loading (not `->load()`)
- `->chunkById()` when the loop modifies or deletes the iterated records

## Queues

- Jobs must be idempotent
- `failed(Throwable $e): void` required on any job that mutates state
- Jobs dispatched inside a transaction must use `->afterCommit()`
- `ShouldBeUnique` + `uniqueId()` when concurrent runs are unsafe
- Set `#[Tries]`, `#[MaxExceptions]`, and `#[Backoff]` explicitly on each job (`Illuminate\Queue\Attributes\*`)
- Set the target queue via the job's `$queue` property or `->onQueue()` at dispatch time

## Testing

- Pest for all tests (see `testing-conventions` skill for project rules)
- Never `RefreshDatabase`
- `Http::fake()` before any test that touches external HTTP
- `AiFake::fake()` before any test that calls AI

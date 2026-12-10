<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record a rule with `record-rule` only when the user explicitly asks for one. Instructions for the work at hand are not rules, no matter how emphatic: "remove this typo", "use X here" are work to do, not rules to record. Never record a rule on your own initiative, as a byproduct of a change, or to summarize what you just did. When the user does ask, pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Use `record-rule` rather than your native memory or notes tool, because native memory is personal and session-scoped, while only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>

---

## Project Overrides — these supersede the Boost guidelines above

The Boost block above is auto-generated generic Laravel guidance. Where this project deviates, the rules below win:

### Validation & response shapes — Spatie Data, not Form Requests / API Resources

- Every resource has exactly **one** canonical `Data` class (spatie/laravel-data) in `app/Actions/{Domain}/Data/`. It is simultaneously: input validation, API response payload, Inertia prop payload, and the source of the generated TypeScript type (spatie/laravel-typescript-transformer).
- **Do not create `FormRequest` classes** for new payloads — validation rules live on the input `Data` class (`rules()`).
- **Do not create `JsonResource` classes** — controllers return `Data` objects (or collections), which serialize to JSON.
- Full conventions: `.cursor/agents/backend-agent.md`.

### Controllers

- **No single-action / `__invoke` controllers.** One controller per domain, split by transport: `Http/Controllers/Web/` (Inertia) and `Http/Controllers/Api/` (JSON). Both call the same action class.
- All business logic lives in action classes (`app/Actions/{Domain}/`); controllers receive, call the action, return.

### Testing

- Implementation agents do **not** write tests — a dedicated Tester agent owns them (`.cursor/agents/tester-agent.md`).
- Tests target **action classes**, never routes/controllers (transport-layer tests are a rare, architect-approved exception).
- **Never use `RefreshDatabase`, `DatabaseMigrations`, `DatabaseTruncation`, or `migrate:fresh`** in tests — no exceptions.
- Run only the test files related to a change, plus `composer checks` (Pint, ESLint, Prettier, TypeScript, Larastan and the Rust-types drift check, without tests). The full suite runs in CI; run it locally only for risky changes such as migrations or shared scopes and policies. See `.agents/skills/testing-conventions/SKILL.md`.

### Authorization — policies and gates

- Authorization uses Laravel policies (`app/Policies/`), gates defined in `AppServiceProvider`, and `ContainerViewer` for container visibility. `spatie/laravel-permission` is **not** used.
- Stack roles are `admin` and `member`. Platform `is_admin` users bypass checks through `Gate::before`.

### Key packages

Installed and in use: `laravel/sanctum` (API tokens for `/api/v1/`), `spatie/laravel-data` (canonical Data classes), `spatie/laravel-typescript-transformer` (generated types in `resources/js/types/generated.d.ts`), `laravel/ai` (standups and container briefs), `laravel/reverb` (live updates).

Never add or change a dependency without approval. Flag it to the human before proceeding.

### Product direction

Plans, specs and decisions live in kviqi itself, in the kviqi launch project, never in the repo. What each release changed is in `CHANGELOG.md`. Before working on agents, runtimes, deployment, or anything that assumes a single hosting environment, read the related tasks there. The same code runs hosted and self-hosted:

- New code must not depend on a Laravel Cloud-only feature, and has no `if hosted` branches. Differences are config values only.
- No hostname or URL is fixed at build time. Files go through the `Storage` facade, and a local volume must work.
- No telemetry or calls home.
- The required services are Postgres, Reverb and the `ai` worker, plus the `agents` worker for API machines. The scheduler, Redis and S3 stay optional.
- Laravel stays at the repo root. Other code lives in `services/runtime`, `apps/desktop` and `crates/`.

`docs/` holds only what people using or self-hosting kviqi need: the user guides in `docs/features/`. Don't add plans, specs or decision records there.

### Releases

kviqi is developed in this private repo and published to the public `kviqi/kviqi` as one clean commit per release, with `CHANGELOG.md` as its notes and the `/changelog` page. Follow the `app-release` skill to release, `runtime-release` for the `kviqi` runtime, and `desktop-release` for the desktop app. Paths listed in `.publishignore` never go public.

---

## Task Lifecycle — Four Paths

| Path       | Command                       | When                                                         |
| ---------- | ----------------------------- | ------------------------------------------------------------ |
| **Fast**   | `/fast`                       | Typos, formatting, single-file fixes (max 2–3 files)         |
| **Bugfix** | `/bugfix`                     | One existing defect, backend or frontend, smallest patch    |
| **Build**  | `/build`                      | Most day-to-day work — multi-file features with clear scope  |
| **Full**   | `/architect` → `/orchestrate` | Unclear requirements, architectural trade-offs, new patterns |

**Default to `/build`** for most work. Use `/bugfix` when the task is restoring behavior that already exists. Use `/architect` → `/orchestrate` only when the task genuinely needs interrogation and a spec. Every implementation task goes through one of these commands — do not dispatch agents directly.

## Agent Routing

When work falls into a clear domain, delegate to the matching sub-agent rather than implementing directly:

- **bugfix-agent** — one existing defect in either backend or frontend; smallest patch, no new behavior (`/bugfix`)
- **backend-agent** — any change in `app/`, `routes/`, `database/`, `config/`, `tests/`
- **frontend-agent** — any change in `resources/js/`
- **rust-agent** — any Rust change: the root `Cargo.toml`, `apps/desktop/`, and `services/runtime/` once it is ported to Rust
- **tester-agent** — writes action tests after implementation
- **code-review-agent** — mandatory gate before completion
- **standards-agent** + **code-review-agent** — run together via `/pre-pr`
- **documentation-agent** — only for user-facing or contract changes

## Running as a kviqi agent

When kviqi runs you on a task, you have only the tools kviqi gives the run: file tools, the few commands its instructions list and, in Claude Code and Cursor, subagents. You have no slash commands, so the task lifecycle above doesn't apply. Instead:

- Do the task in this run. Hand a part to a subagent only when it's large and independent, since each subagent reads the context again. In Cursor, the agents in `.cursor/agents` are subagents you can use. In Claude Code, use its built-in ones and tell them which agent file in `.cursor/agents` to follow.
- Follow the conventions in `.ai/rules`, the skills in `.agents/skills` (Claude Code has them as `repo:` skills; otherwise read the files) and the agent file in `.cursor/agents` for the area you change.
- Write the tests yourself, or have a subagent write them, against action classes, as `testing-conventions` says.
- Before you finish, run the affected tests and any checks you're allowed to run. Say in your answer which ones you couldn't run.
- Don't commit, push or open a pull request: kviqi does.
- Don't skip a step because something will review it later. A separate review agent checks the pull request after you.

## Codex and Vibe

Hand-written project skills live in `.agents/skills`. Cursor, Codex, Vibe and kviqi's runs read that folder. Edit those files. Claude Code only reads `.claude/skills`, so each hand-written skill also gets a link there: `ln -s ../../.agents/skills/<name> .claude/skills/<name>`. Every other entry in `.cursor/skills` and `.claude/skills` is a copy generated by Laravel Boost from the list in `boost.json`, so don't edit those by hand.

Codex does not load `.cursor/agents` or `.cursor/commands`.

- **Subagents.** `.codex/agents/*.toml` registers each agent and tells Codex to read `.cursor/agents/<name>.md`. Spawn them by those names (`backend-agent`, `frontend-agent`, and the rest).
- **Slash commands.** When the user invokes `/fast`, `/bugfix`, `/build`, `/architect`, `/orchestrate`, `/pre-pr`, `/backend-architect`, or `/backend-orchestrate`, read `.cursor/commands/<command>.md` and follow that protocol. In Codex, `$<command>` is the same request.

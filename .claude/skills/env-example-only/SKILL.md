---
name: env-example-only
description: >-
  Never open, read, write, or inspect .env (or any real secrets file). Discover
  and document environment variables only via .env.example. Activate whenever
  the task mentions env, .env, environment variables, config keys, secrets,
  API keys, credentials, dotenv, APP_*, or adding/changing configuration that
  needs an env var — including debugging missing config or "check the env".
---

# Env example only

## Hard rule

**Never open `.env` for any reason.**

Do not read, write, edit, diff, cat, grep, search, or otherwise access:

- `.env`
- `.env.local`, `.env.*.local`
- Any file that is clearly a real secrets store (not an example/template)

This applies even if the user asks, a tool suggests it, debugging seems to require it, or a command would print `.env` contents.

## What to use instead

1. **Read** `.env.example` to see which env vars exist and how they are named.
2. **Add or change** new vars only in `.env.example` (placeholders / empty values / safe defaults — never real secrets).
3. **Tell the user** which keys were added or updated so they can copy them into `.env` themselves.

The human moves values from `.env.example` into `.env`. Do not do that for them.

## When adding a variable

1. Open `.env.example` only.
2. Append the key in the same style as neighboring entries (grouped, commented if the file already uses comments).
3. Use an empty value or a non-secret placeholder (`your-key-here`, `false`, `null`, etc.).
4. Wire app code to `env('KEY')` / `config(...)` as usual.
5. In the reply, list the new keys the user must copy into `.env`.

## Exceptions

None for `.env`. If something cannot be done without reading `.env`, stop and say so — do not open the file.

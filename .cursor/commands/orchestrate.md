# orchestrate

Run an implementation task through the full agent pipeline with every agent signal and review verdict visible.

## Protocol

### Step 1 — Read the spec (or confirm alternate path)

If a kviqi task id was provided, read its spec with `get_task` (and `list_subtasks`) and validate that both **Part 1** and **Part 2** are present and complete. If either is missing or incomplete, stop and surface the gaps — do not proceed.

If no spec was provided and the task is **medium complexity** (clear scope, no architectural trade-offs), recommend `/build` instead.

If no spec was provided and the task is **trivially small (single-file, no design surface)**, state that you are using the fast-path and why.

If no spec was provided and the task is **non-trivial with unclear requirements or trade-offs**, stop and tell the user to run `/architect` first.

### Step 2 — Before each dispatch, emit the agent banner

```
▶ [AGENT NAME] — <scope from Part 2>
```

Then invoke the agent.

### Step 3 — After the agent returns

Surface the key result: files changed and any blockers.

If `BLOCKERS` is non-empty, stop and emit:

```
[HUMAN CHECKPOINT] — <AGENT NAME> blocked.
  Reason: <blocker description>
  Required action: <what the human must decide or approve>
```

Do not proceed until the human resolves the blocker.

### Step 4 — Code review gate (mandatory)

Never skip. After the domain agent (and Tester if applicable) complete, invoke `/code-review-agent`. Surface its verdict:

```
◼ [CODE REVIEW] — PASS | PASS_WITH_NOTES | FAIL
```

**If PASS or PASS_WITH_NOTES:** proceed to Documentation Agent (if applicable).

**If FAIL:** re-dispatch the originating agent with the review findings. Maximum 3 iterations. On the third failure, stop and surface an Escalation Report to the human.

### Step 5 — Documentation Agent (only when needed)

Invoke `/documentation-agent` only when:

- User-facing behavior changed
- A new feature was added
- A public contract changed (API/DTO/event/message)
- A user guide in `docs/features/` or `CHANGELOG.md` needs the change

Skip for refactors, small bug fixes, formatting, internal-only changes.

### Step 6 — Completion

```
✓ Pipeline complete.
  Agents run    : <list>
  Files changed : <list>
  Code review   : PASS | PASS_WITH_NOTES
```

---

## Dispatch order

1. Domain agents: `/backend-agent` and/or `/frontend-agent`
2. `/tester-agent` — only if code was produced
3. `/code-review-agent` — always
4. `/documentation-agent` — only if user-facing or architectural changes

## Human checkpoint conditions

- A deploy/migration/apply is about to be triggered
- Code review flags a breaking contract change
- A task reaches iteration 3 without resolution
- An agent surfaces a decision with significant architectural trade-offs

# pre-pr

Run this when code on the current branch is ready to become a pull request. Runs `/standards-agent` then `/code-review-agent` and reports a combined verdict.

---

## Protocol

### Step 1 — Identify changed files

Run:

```bash
git diff main...HEAD --name-only
```

If the output is empty, stop and report there are no changes to review.

Emit the banner:

```
▶ [PRE-PR] — <branch name> vs main  (<N> files changed)
```

List the changed files.

---

### Step 2 — Standards Verification gate

Emit:

```
▶ [STANDARDS] — auditing <N> files
```

Invoke `/standards-agent` with the list of changed files and the full diff (`git diff main...HEAD`) as context.

Surface the full Standards Verification Report.

**If blockers exist**, stop and emit:

```
[HUMAN CHECKPOINT] — Standards blockers must be resolved before this branch can become a PR.
  Blockers: <list>
  Fix the violations and re-run /pre-pr.
```

**If only warnings exist**, note them and continue — they appear in the final report.

---

### Step 3 — Code Review gate

Emit:

```
▶ [CODE REVIEW] — reviewing <N> files
```

Invoke `/code-review-agent` with the same changed files and diff.

Surface the verdict:

```
◼ [CODE REVIEW] — PASS | PASS_WITH_NOTES | FAIL
```

**If FAIL:** stop and emit:

```
[HUMAN CHECKPOINT] — Code review failed. Resolve findings before opening a PR.
  Findings: <list of blockers from review>
```

---

### Step 4 — Completion report

```
✓ Pre-PR check complete.
  Branch        : <branch name>
  Files checked : <N>
  Standards     : PASS | PASS_WITH_WARNINGS
  Code review   : PASS | PASS_WITH_NOTES
  Warnings      : <list, or "none">

  Ready to open a PR. Suggested title: <one-line summary of the branch changes>
```

The suggested PR title is derived from `git log main...HEAD --oneline`. Keep it under 70 characters.

Do **not** open the PR automatically — this is a human action.

---

## What /pre-pr does NOT do

- Does not implement or fix violations — surface only.
- Does not open or draft the PR.
- Does not run tests — those should have been run during build/orchestrate.
- Does not push the branch.

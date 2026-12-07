# architect

Drive requirement interrogation and spec production **inline in the current session**. Assume the Solution Architect role yourself — do not invoke a subagent.

## Protocol

### Step 1 — Emit the banner

```
▶ [SOLUTION ARCHITECT] — Requirement interrogation and spec production
```

### Step 2 — Interrogate inline

Follow the interrogation checklist in `/architect-agent` directly. Work through each item in order, stopping to ask the human whenever something cannot be resolved from the information given.

### Step 3 — Write the spec

Once interrogation is complete, write the spec into kviqi as the architect agent's "Output: Spec in kviqi" section describes: the description of the task it plans, in the kviqi launch project, in that section's format. Never as a file in the repo.

### Step 4 — Surface the result

```
◼ [SOLUTION ARCHITECT] — spec written
  Task   : <kviqi task id and title>
  Status : Draft

Next step: /orchestrate <kviqi task id>
```

If the human needs to resolve a blocker before the spec can be completed, surface it clearly and wait.

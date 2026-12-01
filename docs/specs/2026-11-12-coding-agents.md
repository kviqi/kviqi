# Spec: Coding agents and pull requests

**Date:** 2026-11-12
**Author:** MKF
**Status:** Approved
**Scope:** Full-stack, plus the Rust runtime

Phase 6 of the [agent platform plan](2026-10-30-agent-platform.md), built in three slices.

**Progress.** Slices 1 and 2 are built and covered by action tests and runtime tests. Slice 3 is built and covered by action tests and runtime tests. Not checked by hand yet: a real coding run against GitHub.

---

## Part 1 — Requirements

### Problem & goal

Assign a task to a coding agent, and a pull request appears on the task. Attach any pull request to a task, and follow it there until it's merged. A code review agent reviews pull requests.

### Decisions

1. **GitHub access, personal setup.**
    - Writing (pushing branches, opening pull requests, posting reviews) uses the owner's own `gh` login on the machine where the agent runs. The server never holds write access.
    - Reading pull request status, reviews and checks uses one read-only fine-grained GitHub token per stack, stored encrypted like the AI key.
    - The settings page says this is the personal setup, and that a GitHub App is the planned setup for a workplace.
2. **A repository is linked to a project or a sprint series.** Agents working on a task in that container may branch and open pull requests on it. A repository stores its setup and test commands on the server, never in a file in the repo, because an agent or a pull request could change that file.
3. **The agent edits, and kviqi ships.**
    - A coding agent may read and edit files in its own working copy. It may run only the repository's test commands, plus `git status` and `git diff`. kviqi commits its work.
    - When it finishes, the runtime (not the agent) commits anything left, pushes the branch `kviqi/<task public id>`, and opens a **draft** pull request with `gh`. The pull request is the review, so there is no approval step.
4. **One working copy per task.**
    - The runtime keeps a cached clone of each repository, and a git worktree per task under its data folder.
    - The repository's setup command runs the first time a worktree is created.
    - Follow-up runs on the same task reuse the worktree and branch. The pull request is updated instead of opened again.
5. **Pull request status is refreshed lazily.** There is no scheduler: status refreshes when a task with pull requests is opened, at most once a minute per pull request, and in the background after an agent opens one.
6. **The code review agent works through `gh`.** It checks out the pull request's branch read-only in a worktree, reviews the diff, and posts one review comment on GitHub through the owner's `gh`. It also posts a short summary as a task comment.

### Slices

| Slice | What | Done when |
|---|---|---|
| 1 | Repositories, the GitHub read token, and pull requests on tasks (attach by URL, status, reviews, checks) | A person links a repo, attaches a PR to a task, and sees its live status |
| 2 | Coding agent: working copies, edits, tests, push, draft PR, attached to the task. Follow-up runs reuse the working copy | Assigning a coding agent puts a PR on the task |
| 3 | `code_review` agent kind | Assigning a review agent to a task with a PR posts a review on GitHub, plus a summary on the task |

### Slice 1 scope

- **Tables:**
    - `ai_repositories`: `stack_id`, `public_id`, `name` as `owner/repo`, `remote_url`, `default_branch`, `setup_commands`, `test_commands`, `created_by`.
    - `container_repositories`: links a repository to a container, at most one per container.
    - `task_pull_requests`:
        - `task_id`, `repository_id` (nullable), `url`, `owner`, `repo`, `number`, `title`
        - `state` (`open`, `draft`, `closed` or `merged`), `review_decision`, `checks_state`
        - `head_branch`, `author_login`, `last_synced_at`, `attached_by` (user, agent user or null), `run_id` (nullable)
    - The stack's GitHub token is stored encrypted, beside the AI key settings.
- **Actions:**
    - Create, update and delete repositories.
    - Link a repository to a container, and unlink it.
    - Attach a pull request by URL, and detach it.
    - Refresh a pull request's status through the GitHub REST API, with a timeout. A missing token means the URL is shown with "status unavailable".
    - Set and clear the GitHub token. The token is checked by one test call on save, and is never sent back to the client.
- **Who can do what:**
    - Repositories and the token: stack admins.
    - Linking a repository: anyone who can update the container.
    - Attaching a pull request: anyone who can update the task.
- **UI:**
    - Stack settings gets a GitHub page (the token, with the "personal setup" note) and a repositories page.
    - Container settings gets a repository picker.
    - The task sheet gets a "Pull requests" section: attach by URL, then status, review and checks badges, links, and detach.
- **API:** `/api/v1` twins of all of the above.
- **Out of scope for slice 1:** agents creating pull requests.

### Acceptance criteria (slice 1)

- [ ] A stack admin adds a token and a repository, and links the repository to a project.
- [ ] Anyone who can edit a task attaches a pull request by URL. It shows its title, state, review decision and checks, and refreshes when the task is opened.
- [ ] Without a token, the pull request still shows, with "status unavailable".
- [ ] The token is never shown or sent to the browser after it's saved.

### Slice 2 scope

- **Which repository.** A coding agent's run on a task uses the repository linked to the task's container. For a sprint, it uses the repository linked to any container of the same sprint series, preferring the backlog. The run stores it in `ai_runs.repository_id`.
- **The run's context.** `context_snapshot` gets:
    - `repository`: `public_id`, `name`, `clone_url`, `default_branch`, `setup_commands`, `test_commands`
    - `branch`: `kviqi/<task public id>`

  These are taken when the run is queued, so a change to the repository can't affect a run that has already started.
- **No repository.** A coding agent on a task without a linked repository runs as today, with no working copy.
- **The runtime**, for a coding agent with a repository:
    1. It keeps a cached bare clone per repository under its data folder, and fetches it. Git uses the owner's `gh` login for github.com.
    2. It makes a worktree per task on branch `kviqi/<task public id>`. The branch starts from the remote branch if it exists, and from `origin/<default_branch>` otherwise. The setup commands run when the worktree is first made.
    3. It runs `claude` in the worktree. `claude` may use Read, Edit, Write, Glob and Grep. Its Bash is limited to exactly `git status`, `git diff`, `git diff --staged` and each test command. It doesn't commit. The run gets 30 minutes and $5.
    4. It commits the agent's changes. If the branch has no commits beyond the default branch, it ends with "no changes". Otherwise it pushes the branch, then reuses the open pull request for the branch, or opens a **draft** one with `gh`.
    5. Only one run at a time works in a worktree.
- **The report.** A finished attempt reports `pull_request_url`. The server attaches that pull request to the task as the agent, with `run_id`, if it belongs to the run's repository. The result comment links to it.
- **Out of scope for slice 2:** the review agent, and cleaning up worktrees.

### Slice 3 scope

- **A new agent kind, `code_review`.** Its assignment prompt asks it to review the task's pull request. Its review is posted on GitHub, and its summary on the task.
- **Which pull request.** When a code review agent's run on a task is queued, it reviews the task's latest attached pull request that:
    - is on one of the stack's repositories (`repository_id` is set), and
    - isn't closed or merged (a pull request whose status is unknown counts).

  The run stores the repository in `ai_runs.repository_id` and the pull request's link in `ai_runs.pull_request_url`, so the result comment links it.
- **The run's context.** `context_snapshot` gets:
    - `repository`: the same shape as a coding run's
    - `pull_request`: `number`, `url`, `title`

  A review run on a task without such a pull request runs as today, with no working copy, and says so.
- **The runtime**, for a code review agent with a pull request:
    1. It asks `gh pr view` for the pull request's base branch and head commit, and fails if the pull request is closed or merged.
    2. It fetches the base branch and `refs/pull/<number>/head` into the cached bare clone.
    3. It makes a fresh detached worktree at the head commit, under `<data>/reviews/<owner>__<repo>/<number>`, with symlinks checked out as plain files and Git LFS downloads off. No setup or test commands run: the pull request's code is never run.
    4. It runs `claude` in the worktree with Read, Glob and Grep, and Bash limited to exactly `git status`, `git diff --no-ext-diff --no-textconv [--stat] <base>...HEAD` and `git log --oneline <base>..HEAD`, where `<base>` is the base branch's remote-tracking ref. It can't edit files. The run gets 30 minutes and $3.
    5. kviqi posts `claude`'s answer, with the run's secrets and the runtime's token removed, as one comment review with `gh pr review --comment`. A comment review works on your own pull requests, which matters because the coding agent's pull requests are opened with the same `gh` login.
    6. Only one run at a time reviews a pull request.
- **The result.** The summary is posted on the task as the agent's comment, with a link to the pull request.
- **Out of scope for slice 3:** line comments, approving or requesting changes, reviewing more than one pull request per run, and starting reviews automatically when a pull request opens.

### Risks

| Risk | Mitigation |
|---|---|
| A coding agent running commands on a laptop | Only the repository's own test commands and read-only git are allowed. Pushing and opening PRs are done by kviqi, as drafts. But a test command runs code the agent can edit (`package.json`, a Makefile), so with any test command the agent can effectively run anything as the owner. The docs recommend running coding agents on the homelab or in Coder |
| A pull request, maybe from a fork, tries to make the review agent leak files into a public review | Coding and review runs may read (and coding runs edit) only inside their worktree, by path rules and `--restricted`. A review checkout has no symlinks and never runs the pull request's code. The runtime's token and the run's secrets are removed before anything is posted |
| Stack admins set the setup and test commands, which run on the agent owner's machine | In the personal setup, the owner is the admin. Commands are shown in the run's events. A workplace setup runs coding agents in a sandbox (Coder or the homelab) |
| GitHub rate limits | Refresh at most once a minute per pull request, and only when someone looks |
| A leaked read token | It's read-only and fine-grained, encrypted at rest, and never returned to the browser |

# Spec: Shared agents

**Date:** 2026-11-17
**Author:** MKF
**Status:** Built, in review. MKF approved decisions 2 and 3 on 2026-11-18, and asked for 8 to allow a personal Claude login for trying it out. The others are Claude's suggestions
**Scope:** Shared machines, shared agents, who can use them, and a Coder template to run them in

## Why

Today every agent is personal. It runs on its owner's computer with its owner's login, and only its owner can start it. That is right for your own work, but a team also wants agents everyone can use: a reviewer anyone can tag, or a coding agent anyone can give a task to, working while every laptop is closed.

A shared agent must not use one person's computer. It runs on a machine that belongs to the stack, such as a Coder workspace on a server, logged in with the company's API key or Vertex AI project.

## What you do

1. A stack admin opens **Runtimes**, chooses **Shared with the stack**, and makes an install command.
2. They run it on a server, or paste the token into a Coder workspace made from the kviqi template. The machine shows up as **Shared** for everyone in the stack.
3. A stack admin creates an agent and picks the shared machine. That makes it a shared agent.
4. Anyone in the stack can now assign it, tag it in a comment, or chat with it, like their own agents.

## Decisions

| # | Decision | Why |
|---|---|---|
| 1 | **Sharing belongs to the machine.** A runtime has `is_shared`. Any agent on a shared machine is a shared agent. Agents get no column of their own | One source of truth. An agent can't be shared while running on someone's laptop |
| 1a | **A shared agent has no owner.** Its `owner_user_id` is empty, set so when it is made or moved onto a shared machine | It belongs to the stack, so the existing "is it yours" checks leave it out without exceptions |
| 2 | **Only stack admins pair shared machines**, with an install token marked shared. The machine's owner is the admin who paired it, for the record. Only stack admins revoke it. Approved; other roles may get it once roles are more granular | Pairing decides whose credentials run everyone's work, so it is an admin's call |
| 3 | **Only stack admins create, change and remove shared agents.** Any stack member can start them. Approved for now; limiting who can use one may come later | Like other stack settings |
| 4 | **A shared agent's runs see what the person who started them sees**, as every run already does | Nobody gets more through a shared agent than they have themselves. The gateway already checks the requester, not the agent's owner |
| 5 | **Approvals go to the person who started the run**, as today | They asked for the work, so they decide what it may do |
| 6 | **A shared agent can only move to another shared machine.** A personal agent moves only between its owner's machines, or onto a shared machine when its owner is a stack admin, which shares it | A shared agent never ends up on one person's computer |
| 7 | **Members see shared machines** on the Runtimes page, read only. Only stack admins revoke them | Members can see where shared agents run without managing them |
| 8 | **The machine's login should be the stack's,** an Anthropic API key or a Vertex AI project. The Coder template holds no logins: they are signed in inside the workspace (changed 2026-11-23, replacing a template subscription token) | Everyone's shared agents run on it, a personal subscription is meant for its owner, and kviqi never handles a Claude login |
| 9 | **Coder workspaces pair with `kviqi login`,** not `setup`. The template's startup script starts `kviqi` itself | Containers have no systemd, and the workspace's home folder keeps the pairing between restarts |

## Coder template

`services/coder/kviqi-docker/` holds a Terraform template for Coder's Docker provider:

- An image with git, curl, Node, PHP with Composer, the GitHub CLI and Claude Code.
- A persistent home volume, so the pairing, repositories and tool logins survive restarts.
- Parameters: the kviqi server, a one-time install token (used once, then ignored), and runs at once.
- No logins: Claude Code and GitHub are signed in inside the workspace and kept in its home folder.
- The startup script installs or updates `kviqi`, pairs it if it isn't paired yet, and runs `kviqi start` in the background, logging to `~/kviqi.log`.

## Out of scope

- **Coder workspaces per task**, created and removed by kviqi. One long-lived workspace runs every shared agent for now. Later, kviqi could ask Coder's API for a fresh workspace per run, so runs never share files.
- **Usage limits per person or per agent.** The runtime's capacity limits how many runs go at once, and each run's cost is recorded. Budgets come later.
- **API-key agents without a machine** (OpenRouter). A shared machine with an API key covers the same need.
- **Making an existing personal machine shared.** It would keep its owner's login. Pair it again as shared instead.

## Acceptance

- A stack admin can make a shared install token. A member can't.
- A machine paired with it is shared, and every member of the stack sees it.
- Only stack admins can put an agent on a shared machine, or change or remove a shared agent.
- Every member of the stack can see, assign, tag and chat with a shared agent, and the run sees only what that member sees.
- Someone in another stack can't see or start it.
- A shared agent can't be moved onto a personal machine.
- The Coder template pairs a workspace with a token and starts kviqi on every start.

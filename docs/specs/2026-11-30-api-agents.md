# Spec: API agents

**Date:** 2026-11-30
**Author:** MKF
**Status:** Accepted. MKF decided 1 and 2 and asked for the plan to be built on 2026-11-30. All four slices are built. Slice 2 is built on the connections of task 646f8Cs4mr, granted per agent or runtime and served through the gateway for every agent, with Ask first added
**Scope:** General agents that run on kviqi's own server through an API key, with no machine, and can use outside MCP servers

## Why

Every agent runs on a machine today: a laptop or a Coder workspace with Claude Code on it. Coding and review agents need that, because they work in a checkout of the code. Most other agents don't. An agent that answers shipping questions only needs a model, kviqi's own tools, and the shipping service's MCP server.

For those agents a machine is overhead: something to install, keep running and sign in. With an API key, kviqi can run them itself.

## What you do

1. A stack admin opens **Runtimes** and adds an **API** machine: picks OpenAI, OpenRouter or Anthropic, pastes the key, and chooses **Shared with the stack** or personal.
2. A stack admin adds the shipping service under **Connections**: its MCP URL and its token. kviqi lists the service's tools, and each tool is set to Off, Ask first or Do it.
3. Someone creates an agent, picks the API machine in **Runs on**, picks a model, and ticks the shipping connection.
4. People chat with the agent, tag it in comments, assign it tasks or give it routines, like any other agent. When it wants to change something in the shipping service, the person who asked gets an approval card first.

## Decisions

| # | Decision | Why |
|---|---|---|
| 1 | **An API machine is a runtime of a new hosted kind, `api`**, like Cursor Cloud: kviqi's server does the runtime's work, with no daemon. It holds the provider and the key (encrypted). Sharing works as for any machine: shared ones are added by stack admins. Decided by MKF | Everything that already hangs off "Runs on" keeps working: who may use an agent, costs per run, moving an agent, revoking a machine |
| 2 | **One generic API kind with a provider picker: OpenAI, OpenRouter or Anthropic.** No other providers for now. Decided by MKF | Three keys cover nearly every model, and OpenRouter covers the rest |
| 3 | **API machines run General agents only.** Coding and code review stay on real machines | They need a checkout, git, the tests and the GitHub CLI |
| 4 | **The model is set per agent,** from the provider's list in `AiProviderCatalog` (OpenRouter takes any `vendor/model`). The machine has a default | Two agents on one key can use different models |
| 5 | **The run loop is laravel/ai on a new `agents` queue,** with its own worker and a `retry_after` longer than a run can last. Jobs are tried once | Long runs on the `ai` queue would stall live updates, and a retried run would act twice (agent-platform spec, "Queue") |
| 6 | **kviqi's tools are the same gateway tools a machine's run gets,** handed to the model in-process, with the run's token, scope, Off / Ask first / Do it modes and approvals unchanged | One set of tools and rules, whichever way the agent runs |
| 7 | **Outside MCP servers are stack connections.** A stack admin adds one: a name, an HTTPS URL, and a bearer token or OAuth sign-in, stored encrypted and never shown again. A stack admin grants it to an agent, or to a runtime so every agent there gets it. kviqi's gateway makes the calls, so it works for agents on machines too | One login per service, kept in one place, and nobody hands a personal agent a company login by accident |
| 8 | **Each outside tool has a mode.** Tools the server marks read-only start as Do it, every other tool as Ask first. A stack admin can set any tool to Off, Ask first or Do it. A routine's run always asks first before a tool that changes something | Reading is safe. Creating a shipment or cancelling an order should be someone's decision |
| 9 | **Ask first on an outside tool posts the usual approval card** to the person who started the run, with the tool and its arguments. When they approve, kviqi makes the call and starts a short follow-up run with the result | The same approval flow as kviqi's own tools, and no run waits open for a person |
| 10 | **Runs see what the person who started them sees,** as every run does today. An outside service sees the connection's login, so a connection's admin decides what that login may do | Nobody gets more through an agent than they have themselves |
| 11 | **Limits per run:** 10 minutes, 25 tool calls, and a cost cap ($2 by default, set per agent). The run stops cleanly at a limit and says so | Same limits as a general run on a machine, and a stuck loop can't run up a bill |
| 12 | **Cost is recorded per run** from the tokens used, priced from a table per model (`config/agent-prices.php`; an OpenRouter model is looked up without its vendor). laravel/ai doesn't pass on OpenRouter's own cost, so the table prices it too. It shows as an estimate | Costs per agent work as they do today |
| 13 | **Keys go in per request,** never through global config | One worker runs many stacks' agents. `ApplyStackAiCredentials` sets global config, which is safe for one-off prompts but not here |
| 14 | **The scheduler starts routines and follow-ups for API machines** every minute. On Laravel Cloud the scheduler is turned on | Machines start them on their sync. An API machine has no sync |
| 15 | **The personal MCP covers it all except secrets:** list and add API machines, connections and their tools, set tool modes, and tick connections on agents. Keys and tokens can only be typed in the app | Every feature gets an MCP tool, and a secret never goes through a chat |

## How a run works

1. A run is queued as today (`QueueAgentRun`). For an API machine it dispatches `RunApiAgentJob` on the `agents` queue, as Cursor Cloud dispatches its start job.
2. The job claims the run with `SyncRuntime::claimRun()`, which issues the run token and builds the manifest.
3. It builds the prompt with the same wording a machine's run gets (`BuildHostedRunPrompt`, shared with Cursor Cloud, copies it from the runtime), plus the agent's skills.
4. It runs a laravel/ai agent with the provider, model and key from the machine, and two sets of tools:
   - kviqi's gateway tools allowed for the run, called in-process under `RunGatewayContext::actFor()`.
   - The tools of each ticked connection whose mode isn't Off, through laravel/mcp's client.
5. Tool calls and text are stored as run events as they happen, so the run's panel shows progress.
6. At the end it reports through `SyncRuntime::applyReport()`, so the answer lands where it does today: the chat, a task comment or a routine's delivery. Usage and cost go on the attempt.
7. Cancelling marks the run cancelled, as today. The job checks between steps and stops.

## Security

- **Keys and tokens** are encrypted, hidden from every API and MCP response, and never sent to the model or written to logs or run events.
- **Outside tool results are untrusted.** They can contain text meant to steer the agent. Ask first by default on anything that changes something is the main guard. Results are marked as outside data in the prompt.
- **Connection URLs** must be HTTPS. On a hosted server, private and local addresses are refused, so a connection can't reach kviqi's own network. A self-hosted install can allow them in config.
- **Approvals** show the exact tool and arguments that will be sent.

## Slices

1. **API machines and server-run agents.** The `api` runtime kind, adding one (provider, key, default model, shared or personal), General agents on it, the `agents` queue and worker, the run loop with kviqi's gateway tools, limits, cost, cancelling, and the personal MCP.
2. **Outside MCP connections.** Stack connections with a bearer token, tool discovery, tool modes, ticking connections on agents, approvals for outside tools, and the personal MCP.
3. **Routines and follow-ups on API machines.** The scheduler, and Laravel Cloud's scheduler turned on.
4. **OAuth sign-in for connections,** for services that don't give out tokens.

## Out of scope

- Coding and code review agents on API machines.
- Providers other than OpenAI, OpenRouter and Anthropic.
- Streaming the answer word by word into chat. Progress shows as run events.

## Deploying

- A second worker on Laravel Cloud: `php artisan queue:work agents --queue=agents --tries=1 --timeout=720`. The `agents` connection in `config/queue.php` sets `retry_after` above that.
- The scheduler turned on (slice 3).
- `.ai/rules/appconfig.md` changes: API run jobs go on `agents`, everything else stays on `ai`.

## Acceptance

- A stack admin adds a shared OpenRouter machine, and a member chats with an agent on it, with no machine running anywhere.
- An agent with the shipping connection answers a question using a read-only tool, and asks first before a tool that changes something. The call is made only after approval.
- A key or token never appears in a response, a log or a run event.
- A run stops at 10 minutes, 25 tool calls or its cost cap, and says why.
- A daily routine on an API agent runs with no machine on (slice 3).

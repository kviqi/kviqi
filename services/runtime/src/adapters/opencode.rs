//! Runs your own installed opencode (`opencode`), an open-source coding agent
//! that works with many model providers, OpenRouter and local models such as
//! Ollama's. In an empty folder it reads the task and answers, and can use
//! the kviqi tools the run was granted. A general agent can also search and
//! read the web. In a coding run's worktree it may read and edit files and
//! run the commands kviqi lists, exactly as written, and in a review or
//! planning run's read-only checkout it may read files and run the read-only
//! `git` commands. See [`super::tool`] for where it runs.
//!
//! Each run starts a private opencode server (`--standalone`), so a
//! background opencode service and its settings play no part. The run's
//! settings go in through `OPENCODE_CONFIG_CONTENT`, which outranks your own
//! and the repository's settings, and the repository's opencode settings
//! aren't read at all. They hold one agent, `kviqi`, whose rules deny
//! everything but what the run may use, and policies that make the kviqi
//! gateway the only MCP server. The run's token is read from a file in its
//! private folder, so it never sits in the environment its commands see.
//! opencode rejects anything else it would ask about, since nobody can
//! answer. It may still read the repository's `AGENTS.md`.
//!
//! A shared agent's run, which anyone in the stack can start, may use only
//! an API key from the environment, a provider from your opencode settings
//! or a local model: never a plan you signed in to, such as a Claude or
//! ChatGPT subscription, or GitHub Copilot. It starts with an empty database
//! in memory, so it sees no login saved in opencode. A personal agent's run
//! uses whatever you set opencode up with.
//!
//! Checked against opencode 2.5.1 on Linux. Two things its rules can't stop:
//! `grep` is checked by what it searches for, not where, so it can show lines
//! of a file `read` may not open, and in a coding run a link the repository
//! holds is followed out of the worktree.

#[cfg(test)]
mod tests;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::{Map, Value, json};

use super::gateway::{self, GatewayEndpoint};
use super::prompt::build_full_prompt;
use super::run::{Exited, ToolName, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::{Commands, Workspace, allowed_read_only_commands, coding_commands};
use crate::cancel::CancelToken;
use crate::private_fs::write_private_file;
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter, as_text};

/// The file in the run's private folder that holds the gateway's
/// `Authorization` header, with the run's token.
pub const AUTHORIZATION_FILE: &str = "opencode-kviqi-authorization";
/// The agent each run's settings define, with the run's rules.
const AGENT: &str = "kviqi";
/// Built-in tools that read files, each by its permission action.
const READ_ACTIONS: &[&str] = &["read", "glob", "grep"];
/// Files no run may read, though it may read the rest of the worktree.
const SECRET_FILES: &[&str] = &["*.env", "*.env.*"];
/// What no coding run may edit: the worktree itself (`.`) and anything outside
/// it (`/*`), while files inside are relative paths. opencode's file tools stay
/// inside anyway, but `opencode_worktree_remove`, which deletes a git worktree,
/// is held back only by these rules.
const NOT_FILES: &[&str] = &[".", "/*"];
/// Providers a shared agent's run may never use: they run on a personal plan.
const PLAN_PROVIDERS: &[&str] = &["claude-agent", "github-copilot"];
const OPENCODE: ToolName = ToolName {
    name: "opencode",
    code: "opencode",
};

/// Runs `opencode`.
pub type OpencodeAdapter = ToolAdapter<Opencode>;

/// opencode, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Opencode;

impl Tool for Opencode {
    const ID: &'static str = "opencode";
    const COMMANDS: Commands = Commands::Exact;
    const LOGINS: &'static [&'static str] = &[
        "ANTHROPIC_API_KEY",
        "OPENAI_API_KEY",
        "OPENROUTER_API_KEY",
        "GEMINI_API_KEY",
        "GOOGLE_GENERATIVE_AI_API_KEY",
        "GROQ_API_KEY",
        "DEEPSEEK_API_KEY",
        "MISTRAL_API_KEY",
        "XAI_API_KEY",
        "TOGETHER_AI_API_KEY",
        "FIREWORKS_API_KEY",
        "CEREBRAS_API_KEY",
        "DASHSCOPE_API_KEY",
        "OPENCODE_API_KEY",
        "OLLAMA_API_KEY",
        "LITELLM_API_KEY",
        "AWS_ACCESS_KEY_ID",
        "AWS_SECRET_ACCESS_KEY",
        "AWS_SESSION_TOKEN",
        "AWS_BEARER_TOKEN_BEDROCK",
    ];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        let endpoint = gateway::endpoint(options.server.as_deref(), manifest.gateway.as_ref());
        let authorization = invocation.private_dir.join(AUTHORIZATION_FILE);
        let written = endpoint.as_ref().is_none_or(|endpoint| {
            write_private_file(&authorization, endpoint.authorization().as_bytes()).is_ok()
        });
        let (true, Some(authorization)) = (written, authorization.to_str()) else {
            return Ok(OPENCODE.fail(emit, "Could not give opencode its settings."));
        };
        let shared = is_shared(manifest);
        let settings = build_settings(
            invocation.workspace,
            endpoint.as_ref(),
            authorization,
            shared,
        );

        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );
        let mut command = process::command(&options.command, invocation.env);
        command
            .args(build_arguments(manifest))
            .current_dir(invocation.cwd)
            .env("OPENCODE_CONFIG_CONTENT", settings.to_string())
            .env("OPENCODE_DISABLE_PROJECT_CONFIG", "1")
            .env("OPENCODE_DISABLE_CLAUDE_CODE", "1");
        // Some plans save no account id, so no policy can tell them from an API key.
        if shared {
            command.env("OPENCODE_DB", ":memory:");
        }

        run_tool(
            OPENCODE,
            command,
            prompt.as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_answer(&exited, emit),
        )
    }
}

/// Whether anyone in the stack can start the agent. A server that doesn't
/// say is treated as saying yes.
fn is_shared(manifest: &RunManifestData) -> bool {
    manifest.agent.get("shared").and_then(Value::as_bool) != Some(false)
}

/// One run with a private server, its JSON events on stdout and its own
/// agent, archived so it stays out of your session lists. It has a title
/// because opencode otherwise asks the model for one. The prompt goes in on
/// stdin.
fn build_arguments(manifest: &RunManifestData) -> Vec<String> {
    let mut arguments: Vec<String> = [
        "run",
        "--standalone",
        "--format",
        "json",
        "--agent",
        AGENT,
        "--archived",
        "--title",
        "kviqi run",
    ]
    .map(String::from)
    .into();
    let model = as_text(manifest.agent.get("model"));
    if !model.is_empty() {
        arguments.extend(["--model".into(), model.into()]);
    }
    arguments
}

/// A permission rule, or a policy statement: policies are binary, and only
/// ever tighten what the rules allow.
fn rule(action: &str, resource: &str, effect: &str) -> Value {
    json!({ "action": action, "resource": resource, "effect": effect })
}

/// Reading every file but secret ones.
fn reading_rules() -> impl Iterator<Item = Value> {
    let reads = READ_ACTIONS.iter().map(|action| rule(action, "*", "allow"));
    let secrets = SECRET_FILES.iter().map(|file| rule("read", file, "deny"));
    reads.chain(secrets)
}

/// The `kviqi` agent's rules: nothing at all, then what the run may use.
/// The last rule that matches wins.
fn permissions(workspace: Workspace<'_>, endpoint: Option<&GatewayEndpoint>) -> Vec<Value> {
    let mut rules = vec![rule("*", "*", "deny")];
    match workspace {
        Workspace::Coding { spec, .. } => {
            rules.extend(reading_rules());
            rules.push(rule("edit", "*", "allow"));
            rules.extend(NOT_FILES.iter().map(|path| rule("edit", path, "deny")));
            rules.extend(coding_commands(spec).map(|command| rule("shell", command, "allow")));
        }
        Workspace::ReadOnly { base, .. } => {
            rules.extend(reading_rules());
            rules.extend(
                allowed_read_only_commands(base, Opencode::COMMANDS)
                    .iter()
                    .map(|command| rule("shell", command, "allow")),
            );
        }
        Workspace::Empty { web: true } => {
            rules.extend(["webfetch", "websearch"].map(|action| rule(action, "*", "allow")));
        }
        Workspace::Empty { web: false } => {}
    }
    rules.extend(endpoint.into_iter().flat_map(|endpoint| {
        endpoint
            .tools
            .iter()
            .map(|tool| rule(&format!("{}_{tool}", gateway::SERVER_NAME), "*", "allow"))
    }));
    rules
}

/// The run's settings: the kviqi gateway as its MCP server, read with the
/// token in the file at `authorization`, the `kviqi` agent with the run's
/// rules, and policies. Only the gateway may run as an MCP server. A shared
/// agent's run also gets policies against plans you signed in to: integrations
/// with an account, such as `openai#acct_1`, and providers that use a login
/// from outside opencode. They back up the empty database `ask` gives it.
fn build_settings(
    workspace: Workspace<'_>,
    endpoint: Option<&GatewayEndpoint>,
    authorization: &str,
    shared: bool,
) -> Value {
    let mut policies = vec![rule("mcp.use", "*", "deny")];
    let mut mcp = Map::new();
    if let Some(endpoint) = endpoint {
        policies.push(rule("mcp.use", gateway::SERVER_NAME, "allow"));
        mcp.insert(
            gateway::SERVER_NAME.into(),
            json!({
                "type": "remote",
                "url": endpoint.url,
                "headers": { "Authorization": format!("{{file:{authorization}}}") },
                "oauth": false,
            }),
        );
    }
    if shared {
        policies.push(rule("integration.use", "*#*", "deny"));
        policies.extend(
            PLAN_PROVIDERS
                .iter()
                .map(|provider| rule("provider.use", provider, "deny")),
        );
    }

    json!({
        "$schema": "https://opencode.ai/config.json",
        "mcp": mcp,
        "agents": {
            AGENT: {
                "mode": "primary",
                "description": "Works on a kviqi task with only what the run allows.",
                "permissions": permissions(workspace, endpoint),
            },
        },
        "policies": policies,
    })
}

/// Reads `opencode run --format json`'s events, one JSON object a line. The
/// answer is the text of the last message that has any, whose parts arrive
/// as pieces to add up. An `error` event fails the run. What each step cost
/// and used is added up. Other events, such as tool calls with their output,
/// are let go as they are read.
fn read_answer(exited: &Exited, emit: &Emitter) -> AdapterResult {
    let mut any_event = false;
    let events: Vec<Value> = exited
        .stdout
        .lines()
        .filter_map(|line| serde_json::from_str::<Value>(line.trim()).ok())
        .filter(|event| event.get("type").is_some_and(Value::is_string))
        .inspect(|_| any_event = true)
        .filter(|event| {
            matches!(
                event["type"].as_str(),
                Some("text" | "step_finish" | "error")
            )
        })
        .collect();
    if !any_event {
        if !exited.succeeded {
            return OPENCODE.stopped(emit, exited);
        }
        return OPENCODE.bad_output(emit);
    }

    let usage = usage_of(&events);
    if let Some(error) = events.iter().rev().find(|event| event["type"] == "error") {
        let error = &error["error"];
        let message = [&error["message"], &error["data"]["message"]]
            .into_iter()
            .filter_map(Value::as_str)
            .find(|text| !text.is_empty())
            .unwrap_or("opencode failed.");
        return OPENCODE.fail(emit, message).with_usage(usage);
    }
    if !exited.succeeded {
        return OPENCODE.stopped(emit, exited).with_usage(usage);
    }

    AdapterResult::succeeded(final_text(&events)).with_usage(usage)
}

/// The text of the last message with any, its parts in order.
fn final_text(events: &[Value]) -> String {
    let mut parts: Vec<((&str, &str), String)> = Vec::new();
    for part in events
        .iter()
        .filter(|event| event["type"] == "text")
        .map(|event| &event["part"])
    {
        let key = (as_text(part.get("messageID")), as_text(part.get("id")));
        let text = as_text(part.get("text"));
        match parts.iter_mut().rev().find(|(known, _)| *known == key) {
            Some((_, so_far)) => so_far.push_str(text),
            None => parts.push((key, text.to_string())),
        }
    }

    let Some(((last, _), _)) = parts.iter().rev().find(|(_, text)| !text.trim().is_empty()) else {
        return String::new();
    };
    parts
        .iter()
        .filter(|((message, _), _)| message == last)
        .map(|(_, text)| text.trim())
        .filter(|text| !text.is_empty())
        .collect::<Vec<_>>()
        .join("\n\n")
}

/// Cost, steps and tokens, added up over every finished step, leaving out
/// what opencode did not send.
fn usage_of(events: &[Value]) -> Value {
    let steps: Vec<&Value> = events
        .iter()
        .filter(|event| event["type"] == "step_finish")
        .map(|event| &event["part"])
        .collect();
    let mut usage = Map::new();
    if steps.is_empty() {
        return Value::Object(usage);
    }
    usage.insert("num_turns".into(), json!(steps.len()));
    if let Some(cost) = steps
        .iter()
        .filter_map(|step| step["cost"].as_f64())
        .reduce(|a, b| a + b)
    {
        usage.insert("total_cost_usd".into(), json!(cost));
    }
    let mut tokens = Value::Object(Map::new());
    for step in steps.iter().filter(|step| step["tokens"].is_object()) {
        add_into(&mut tokens, &step["tokens"]);
    }
    if tokens.as_object().is_some_and(|tokens| !tokens.is_empty()) {
        usage.insert("tokens".into(), tokens);
    }
    Value::Object(usage)
}

/// Adds `more`'s numbers to `total`'s, key by key, at every depth. Whole
/// numbers stay whole.
fn add_into(total: &mut Value, more: &Value) {
    if let (Value::Object(total), Value::Object(more)) = (&mut *total, more) {
        for (key, value) in more {
            match total.get_mut(key) {
                Some(existing) => add_into(existing, value),
                None => {
                    total.insert(key.clone(), value.clone());
                }
            }
        }
        return;
    }
    *total = match (total.as_u64(), more.as_u64()) {
        (Some(a), Some(b)) => json!(a + b),
        _ => match (total.as_f64(), more.as_f64()) {
            (Some(a), Some(b)) => json!(a + b),
            _ => more.clone(),
        },
    };
}

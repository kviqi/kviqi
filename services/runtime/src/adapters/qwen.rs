//! Runs your own installed Qwen Code (`qwen`), Alibaba's coding agent and a
//! fork of Gemini CLI, with the Qwen models or any OpenAI-compatible one. In
//! an empty folder it reads the task and answers, and can use the kviqi tools
//! the run was granted. A general agent can also search and read the web.
//! In a coding run's worktree it may read and edit files and run the
//! commands kviqi lists, and in a review or planning run's read-only checkout
//! it may read files and run `git status`, with the checkout's diff in its
//! prompt. See
//! [`super::tool`] for where it runs.
//!
//! Each run gets its own settings file through `QWEN_CODE_SYSTEM_SETTINGS_PATH`,
//! which outranks your own and the repository's settings. It allows only the
//! built-in tools the run may use, in both the older `tools` settings and the
//! newer `permissions`, makes the kviqi gateway the only MCP server, and
//! reads no `QWEN.md`. It may still read the repository's `AGENTS.md`.
//! Built from the Qwen Code docs: the first real run is the check.

#[cfg(test)]
mod tests;

use std::ffi::OsString;

use kviqi_api::generated::agent_runtime::RunManifestData;
use serde_json::{Value, json};

use super::gateway::{self, GatewayEndpoint};
use super::gemini::base_settings;
use super::prompt::build_full_prompt;
use super::run::{Exited, ToolName, fail, read_result_from, run_tool};
use super::tool::{Invocation, Tool, ToolAdapter, ToolOptions};
use super::workspace::{Commands, Workspace, allowed_read_only_commands, coding_commands};
use crate::anthropic_compatible::refusal;
use crate::cancel::CancelToken;
use crate::private_fs::write_private_file;
use crate::process;
use crate::types::{AdapterError, AdapterResult, Emitter, as_text};
use crate::vertex::last_value;

/// The run's settings file's name, in its private folder.
pub const SETTINGS_FILE: &str = "qwen-settings.json";
/// Built-in tools, each by its name in the older `tools` settings and in
/// the rules of the newer `permissions` settings.
const READ_TOOLS: &[(&str, &str)] = &[
    ("read_file", "Read"),
    ("grep_search", "Grep"),
    ("glob", "Glob"),
    ("list_directory", "ListFiles"),
];
const EDIT_TOOLS: &[(&str, &str)] = &[("write_file", "Write"), ("edit", "Edit")];
const WEB_TOOLS: &[(&str, &str)] = &[("web_fetch", "WebFetch"), ("web_search", "web_search")];
const SHELL_TOOL: (&str, &str) = ("run_shell_command", "Bash");

/// A built-in tool by both its names.
type Named = (&'static str, &'static str);
/// Built-in tools a run in an empty folder may never use: they write files
/// or run commands.
const NEVER_TOOLS: &[(&str, &str)] = &[("write_file", "Write"), ("edit", "Edit"), SHELL_TOOL];
/// The start of an Alibaba Coding Plan key.
const CODING_PLAN_KEY_PREFIX: &str = "sk-sp-";
const QWEN: ToolName = ToolName {
    name: "Qwen Code",
    code: "qwen",
};

/// Runs `qwen`.
pub type QwenAdapter = ToolAdapter<Qwen>;

/// Qwen Code, as a [`Tool`].
#[derive(Debug, Default)]
pub struct Qwen;

impl Tool for Qwen {
    const ID: &'static str = "qwen";
    const COMMANDS: Commands = Commands::Prefix;
    const LOGINS: &'static [&'static str] = &[
        "OPENAI_API_KEY",
        "DASHSCOPE_API_KEY",
        "QWENCLOUD_API_KEY",
        "QWENCLOUD_TOKEN_PLAN_API_KEY",
        "ANTHROPIC_API_KEY",
        "GEMINI_API_KEY",
    ];

    fn ask(
        &self,
        options: &ToolOptions,
        manifest: &RunManifestData,
        invocation: &Invocation<'_>,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        if let Some(reason) = login_refusal(invocation.env) {
            return Ok(fail(emit, reason, "provider_not_allowed"));
        }

        // The settings file holds the gateway token, and is removed with the folder.
        let endpoint = gateway::endpoint(options.server.as_deref(), manifest.gateway.as_ref());
        let settings_path = invocation.private_dir.join(SETTINGS_FILE);
        let settings = build_settings(invocation.workspace, endpoint.as_ref());
        if write_private_file(&settings_path, settings.to_string().as_bytes()).is_err() {
            return Ok(QWEN.fail(emit, "Could not give Qwen Code its settings."));
        }

        let prompt = build_full_prompt(
            manifest,
            endpoint.as_ref(),
            invocation.workspace,
            Self::COMMANDS,
        );
        let mut command = process::command(&options.command, invocation.env);
        command
            .args(build_arguments(manifest, invocation.workspace))
            .current_dir(invocation.cwd)
            .env("QWEN_CODE_SYSTEM_SETTINGS_PATH", &settings_path)
            .env("QWEN_USAGE_STATISTICS_ENABLED", "false");

        run_tool(
            QWEN,
            command,
            prompt.as_bytes(),
            invocation.time_limit,
            emit,
            cancel,
            |exited| read_answer(&exited, emit),
        )
    }
}

/// Why this machine's Qwen Code login may not be used for kviqi's automated
/// runs: kviqi doesn't run agents on Alibaba's Coding Plan or on
/// Qwen Code's own account login. A pay-as-you-go key is fine.
fn login_refusal(env: &[(OsString, OsString)]) -> Option<&'static str> {
    if let Some(reason) = refusal(env, &["OPENAI_BASE_URL", "ANTHROPIC_BASE_URL"]) {
        return Some(reason);
    }
    let keys: Vec<&str> = Qwen::LOGINS
        .iter()
        .filter_map(|login| last_value(env, login))
        .filter(|key| !key.trim().is_empty())
        .collect();
    if keys
        .iter()
        .any(|key| key.trim().starts_with(CODING_PLAN_KEY_PREFIX))
    {
        return Some(
            "That looks like an Alibaba Coding Plan key (sk-sp-…), and kviqi doesn't run agents on the Coding Plan. Use a pay-as-you-go Model Studio key instead.",
        );
    }
    if keys.is_empty() {
        return Some(
            "kviqi doesn't run agents on Qwen Code's account login. Give it a pay-as-you-go API key instead, such as DASHSCOPE_API_KEY in ~/.config/kviqi/env.",
        );
    }
    None
}

/// Headless mode with JSON output. A coding run may edit files without
/// asking. The prompt goes in on stdin.
fn build_arguments(manifest: &RunManifestData, workspace: Workspace<'_>) -> Vec<String> {
    let mut arguments = vec!["--output-format".to_string(), "json".into()];
    if matches!(workspace, Workspace::Coding { .. }) {
        arguments.extend(["--approval-mode".into(), "auto-edit".into()]);
    }
    let model = as_text(manifest.agent.get("model"));
    if !model.is_empty() {
        arguments.extend(["--model".into(), model.into()]);
    }
    arguments
}

/// The built-in tools a run may use, and those it may never use, each by
/// both its names.
fn built_in_tools(workspace: Workspace<'_>) -> (Vec<(String, String)>, &'static [Named]) {
    let named = |tools: &[(&str, &str)]| {
        tools
            .iter()
            .map(|(tool, rule)| (tool.to_string(), rule.to_string()))
            .collect::<Vec<_>>()
    };
    let shell = |command: &str| {
        (
            format!("{}({command})", SHELL_TOOL.0),
            format!("{}({command})", SHELL_TOOL.1),
        )
    };

    match workspace {
        Workspace::Coding { spec, .. } => {
            let mut tools = named(READ_TOOLS);
            tools.extend(named(EDIT_TOOLS));
            tools.extend(coding_commands(spec).map(shell));
            (tools, &[])
        }
        Workspace::ReadOnly { base, .. } => {
            let mut tools = named(READ_TOOLS);
            let commands = allowed_read_only_commands(base, Qwen::COMMANDS);
            tools.extend(commands.iter().map(|command| shell(command)));
            (tools, EDIT_TOOLS)
        }
        Workspace::Empty { web: true } => (named(WEB_TOOLS), NEVER_TOOLS),
        Workspace::Empty { web: false } => (Vec::new(), NEVER_TOOLS),
    }
}

/// The run's settings: the built-in tools it may use, in both the `tools`
/// settings and the `permissions` rules, with the kviqi tools it was
/// granted, on top of what every run's settings share (see [`base_settings`]).
fn build_settings(workspace: Workspace<'_>, endpoint: Option<&GatewayEndpoint>) -> Value {
    let (tools, never) = built_in_tools(workspace);
    let (core, mut allow): (Vec<String>, Vec<String>) = tools.into_iter().unzip();
    allow.extend(
        endpoint
            .into_iter()
            .flat_map(GatewayEndpoint::qualified_tools),
    );
    let (exclude, deny): (Vec<&str>, Vec<&str>) = never.iter().copied().unzip();

    let mut settings = base_settings(endpoint);
    settings["tools"] = json!({ "core": core, "exclude": exclude });
    settings["permissions"] = json!({ "allow": allow, "deny": deny });
    settings
}

/// Reads `qwen`'s JSON answer: a list of messages that ends with a `result`
/// like `claude`'s.
fn read_answer(exited: &Exited, emit: &Emitter) -> AdapterResult {
    let result = match serde_json::from_str::<Value>(exited.stdout.trim()) {
        Ok(Value::Array(messages)) => messages
            .into_iter()
            .rev()
            .find(|message| message["type"] == "result"),
        _ => None,
    };
    read_result_from(QWEN, result, exited, emit)
}

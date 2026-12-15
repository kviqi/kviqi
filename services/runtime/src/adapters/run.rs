//! What every tool's runs share: their private folder, their limits, and how
//! a failed run is reported.

use std::io;
use std::process::Command;
use std::time::Duration;

use serde_json::{Map, Value, json};

use super::gateway;
use super::{antigravity, codex, cursor, gemini, opencode, qwen};
use crate::cancel::CancelToken;
use crate::process::{self, Finished, Limits};
use crate::redact::last_bytes;
use crate::types::{AdapterError, AdapterResult, Emitter};

/// The longest a run in an empty folder may take.
pub const TIME_LIMIT: Duration = Duration::from_secs(10 * 60);
/// The start of each run's empty private folder's name, in the temp folder.
pub const RUN_DIR_PREFIX: &str = "kviqi-run-";
/// What a run stopped by a signal can leave in its folder: the kviqi tools'
/// config for Claude Code, Gemini CLI or Qwen Code, whose token has expired
/// by then, Codex's answer, Cursor's and Antigravity's settings and MCP
/// servers, and opencode's gateway login.
pub const RUN_DIR_LEFTOVERS: &[&str] = &[
    gateway::CONFIG_FILE,
    gemini::SETTINGS_FILE,
    qwen::SETTINGS_FILE,
    codex::ANSWER_FILE,
    cursor::CONFIG_FILE,
    cursor::MCP_FILE,
    antigravity::SETTINGS_FILE,
    antigravity::MCP_FILE,
    opencode::AUTHORIZATION_FILE,
];
/// The most a tool may print before it is stopped.
pub const MAX_OUTPUT_BYTES: usize = 10 * 1024 * 1024;
/// How much of the end of a tool's error output a failed run reports.
pub const MAX_ERROR_BYTES: usize = 4 * 1024;

/// Reports a failed run, with `message` as its last event.
pub fn fail(emit: &Emitter, message: &str, error_code: &str) -> AdapterResult {
    emit.emit("run.failed", json!({ "message": message }));
    AdapterResult::failed(error_code)
}

/// What a tool printed when it exited by itself.
pub struct Exited {
    pub succeeded: bool,
    pub stdout: String,
    pub stderr: String,
}

impl Exited {
    /// The end of what the tool printed to stderr, or `fallback` when it printed nothing.
    pub fn error_message<'a>(&'a self, fallback: &'a str) -> &'a str {
        match self.stderr.trim() {
            "" => fallback,
            message => last_bytes(message, MAX_ERROR_BYTES),
        }
    }
}

/// A tool, by the name a person knows it by and the start of its error codes.
#[derive(Clone, Copy)]
pub struct ToolName {
    /// Such as "Claude Code".
    pub name: &'static str,
    /// Such as "claude", for `claude_error`.
    pub code: &'static str,
}

impl ToolName {
    /// Reports the tool's failure with `message`.
    pub fn fail(self, emit: &Emitter, message: &str) -> AdapterResult {
        fail(emit, message, &format!("{}_error", self.code))
    }

    /// Reports that the tool failed without saying why: the end of what it
    /// printed to stderr, if anything.
    pub fn stopped(self, emit: &Emitter, exited: &Exited) -> AdapterResult {
        let fallback = format!("{} stopped unexpectedly.", self.name);
        self.fail(emit, exited.error_message(&fallback))
    }

    /// Reports that the tool's answer could not be read.
    pub fn bad_output(self, emit: &Emitter) -> AdapterResult {
        fail(
            emit,
            &format!("{} gave an answer kviqi could not read.", self.name),
            &format!("{}_bad_output", self.code),
        )
    }
}

/// Runs a tool's `command` with `stdin`, and reads what it printed with
/// `read`. It stopping early is reported as the run's result: missing,
/// broken, too slow or cancelled.
pub fn run_tool(
    tool: ToolName,
    command: Command,
    stdin: &[u8],
    time_limit: Duration,
    emit: &Emitter,
    cancel: &CancelToken,
    read: impl FnOnce(Exited) -> AdapterResult,
) -> Result<AdapterResult, AdapterError> {
    if cancel.is_cancelled() {
        return Err(AdapterError::Cancelled);
    }
    let finished = process::run(
        command,
        stdin,
        Limits {
            time_limit,
            max_output_bytes: MAX_OUTPUT_BYTES,
            cancel: Some(cancel),
        },
    );

    Ok(match finished {
        Err(error) if error.kind() == io::ErrorKind::NotFound => fail(
            emit,
            &format!("{} was not found on this machine.", tool.name),
            "tool_not_found",
        ),
        Err(_) => tool.fail(emit, &format!("{} stopped unexpectedly.", tool.name)),
        Ok(Finished::Cancelled) => return Err(AdapterError::Cancelled),
        Ok(Finished::Killed) => fail(
            emit,
            &format!("{} took too long and was stopped.", tool.name),
            "timed_out",
        ),
        Ok(Finished::Exited {
            status,
            stdout,
            stderr,
        }) => read(Exited {
            succeeded: status.success(),
            stdout: into_text(stdout),
            stderr: into_text(stderr),
        }),
    })
}

/// `bytes` as text, without copying them when they are already UTF-8.
fn into_text(bytes: Vec<u8>) -> String {
    String::from_utf8(bytes)
        .unwrap_or_else(|error| String::from_utf8_lossy(error.as_bytes()).into_owned())
}

/// Reads a JSON result like `claude`'s, which Cursor's agent also prints:
/// `result`, `subtype`, `is_error` and what the run used. A failure without
/// JSON reports the end of what the tool printed to stderr.
pub fn read_result(tool: ToolName, exited: &Exited, emit: &Emitter) -> AdapterResult {
    let output = serde_json::from_str::<Value>(&exited.stdout)
        .ok()
        .filter(|output| !output.is_null());
    read_result_from(tool, output, exited, emit)
}

/// [`read_result`] with the JSON result already found in what the tool printed.
pub fn read_result_from(
    tool: ToolName,
    output: Option<Value>,
    exited: &Exited,
    emit: &Emitter,
) -> AdapterResult {
    let Some(output) = output else {
        if !exited.succeeded {
            return tool.stopped(emit, exited);
        }
        return tool.bad_output(emit);
    };

    let usage = usage_of(&output);

    if output.get("is_error").and_then(Value::as_bool) == Some(true)
        || output.get("subtype").and_then(Value::as_str) != Some("success")
    {
        let fallback = format!("{} failed.", tool.name);
        let message = [output.get("result"), output.get("subtype")]
            .into_iter()
            .flatten()
            .filter_map(Value::as_str)
            .find(|text| !text.is_empty())
            .unwrap_or(&fallback);
        return tool.fail(emit, message).with_usage(usage);
    }

    let summary = output
        .get("result")
        .and_then(Value::as_str)
        .unwrap_or_default();
    AdapterResult::succeeded(summary).with_usage(usage)
}

/// Cost, turns, time and tokens, leaving out what the tool did not send.
fn usage_of(output: &Value) -> Value {
    let usage: Map<String, Value> = [
        ("total_cost_usd", "total_cost_usd"),
        ("num_turns", "num_turns"),
        ("duration_ms", "duration_ms"),
        ("tokens", "usage"),
    ]
    .into_iter()
    .filter_map(|(key, field)| Some((key.to_string(), output.get(field)?.clone())))
    .collect();

    Value::Object(usage)
}

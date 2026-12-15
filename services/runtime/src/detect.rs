//! Finds the AI tools installed on this machine.

use std::ffi::{OsStr, OsString};
use std::thread;
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RuntimeToolData;

use crate::process::{self, Finished, Limits};
use crate::{anthropic_compatible, vertex};

/// Each tool's id, and the command that runs it.
const KNOWN_TOOLS: [(&str, &str); 7] = [
    ("claude", "claude"),
    ("gemini", "gemini"),
    ("codex", "codex"),
    ("cursor", "cursor-agent"),
    ("qwen", "qwen"),
    ("antigravity", "agy"),
    ("opencode", "opencode"),
];

/// The command that runs the tool `id`: its id, unless it is known by another name.
pub fn command_for(id: &str) -> &str {
    KNOWN_TOOLS
        .iter()
        .find(|(known, _)| *known == id)
        .map_or(id, |(_, command)| command)
}

const PROBE_TIMEOUT: Duration = Duration::from_secs(5);
const MAX_PROBE_OUTPUT_BYTES: usize = 1024 * 1024;

/// Asks a command for its version: the first line of `<command> --version`.
/// A missing or broken command gives `None`.
pub fn probe_command(command: &str) -> Option<String> {
    let env: Vec<_> = std::env::vars_os().collect();
    let mut probe = process::command(OsStr::new(command), &env);
    probe.arg("--version");

    let finished = process::run(
        probe,
        b"",
        Limits {
            time_limit: PROBE_TIMEOUT,
            max_output_bytes: MAX_PROBE_OUTPUT_BYTES,
            cancel: None,
        },
    )
    .ok()?;

    match finished {
        Finished::Exited { status, stdout, .. } if status.success() => {
            let stdout = String::from_utf8_lossy(&stdout);
            Some(stdout.trim().lines().next().unwrap_or_default().to_string())
        }
        _ => None,
    }
}

/// Finds which AI tools are installed, and where each gets its model with the
/// environment the tools will run with. The pretend agent is always available.
pub fn detect_tools(env: &[(OsString, OsString)]) -> Vec<RuntimeToolData> {
    detect_tools_with(probe_command, env)
}

/// [`detect_tools`] with another way to ask for a version. Probes run in parallel.
pub fn detect_tools_with(
    probe: impl Fn(&str) -> Option<String> + Sync,
    env: &[(OsString, OsString)],
) -> Vec<RuntimeToolData> {
    let found: Vec<RuntimeToolData> = thread::scope(|scope| {
        let probes: Vec<_> = KNOWN_TOOLS
            .iter()
            .map(|(id, command)| {
                let probe = &probe;
                (*id, scope.spawn(move || probe(command)))
            })
            .collect();

        probes
            .into_iter()
            .filter_map(|(id, handle)| {
                let version = handle.join().ok().flatten()?;
                Some(RuntimeToolData {
                    id: id.into(),
                    version: Some(version),
                    provider: vertex::provider_for(id, env)
                        .or_else(|| anthropic_compatible::provider_for(id, env))
                        .map(String::from),
                })
            })
            .collect()
    });

    std::iter::once(RuntimeToolData {
        id: "pretend".into(),
        version: None,
        provider: None,
    })
    .chain(found)
    .collect()
}

#[cfg(test)]
mod tests {
    use std::sync::Mutex;

    use super::*;

    #[test]
    fn finds_installed_tools_and_always_offers_the_pretend_agent() {
        let tools = detect_tools_with(
            |command| (command == "claude").then(|| "2.1.0 (Claude Code)".to_string()),
            &[],
        );

        assert_eq!(
            tools,
            vec![
                RuntimeToolData {
                    id: "pretend".into(),
                    version: None,
                    provider: None,
                },
                RuntimeToolData {
                    id: "claude".into(),
                    version: Some("2.1.0 (Claude Code)".into()),
                    provider: None,
                },
            ]
        );
    }

    #[test]
    fn says_which_tools_get_their_model_from_vertex() {
        let env: Vec<(OsString, OsString)> = vertex::settings("acme-ai", "global")
            .iter()
            .map(|(key, value)| ((*key).into(), (*value).into()))
            .collect();

        let tools = detect_tools_with(|command| Some(format!("{command} 1.0")), &env);

        let providers: Vec<(&str, Option<&str>)> = tools
            .iter()
            .map(|tool| (tool.id.as_str(), tool.provider.as_deref()))
            .collect();
        assert_eq!(
            providers,
            [
                ("pretend", None),
                ("claude", Some("vertex")),
                ("gemini", Some("vertex")),
                ("codex", None),
                ("cursor", None),
                ("qwen", None),
                ("antigravity", None),
                ("opencode", None),
            ]
        );
    }

    #[test]
    fn looks_for_cursor_and_antigravity_under_their_command_names() {
        let commands = Mutex::new(Vec::new());

        detect_tools_with(
            |command| {
                commands.lock().unwrap().push(command.to_string());
                None
            },
            &[],
        );

        let mut commands = commands.into_inner().unwrap();
        commands.sort();
        assert_eq!(
            commands,
            [
                "agy",
                "claude",
                "codex",
                "cursor-agent",
                "gemini",
                "opencode",
                "qwen"
            ]
        );
    }

    #[test]
    fn a_missing_command_has_no_version() {
        assert_eq!(probe_command("/nonexistent/kviqi-no-such-tool"), None);
    }
}

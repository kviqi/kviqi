//! The adapter against a fake `cursor-agent`: a shell script that records how
//! it was called and the settings it was given, then answers.

use std::fs;
use std::path::{Path, PathBuf};
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunGatewayData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::{Value, json};

use super::*;
use crate::temp_dir::TempDir;
use crate::test_support::{Origin, collect_events, fake_gh, has_git, install_script, reply_with};
use crate::types::AgentAdapter;

const GATEWAY_TOKEN: &str = "gw0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0";
const SERVER: &str = "https://kviqi.example.com";
const SUCCESS: &str = r#"{"type":"result","subtype":"success","is_error":false,"duration_ms":1234,"result":"Start with the timeout.","session_id":"s1"}"#;

fn manifest(kind: &str) -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent: json!({"tool": "cursor", "kind": kind, "name": "Cursa", "model": "sonnet-4"}),
        context: Some(json!({"task": {"title": "Fix the login", "description": "It times out."}})),
        gateway: Some(RunGatewayData {
            path: "/mcp/agents".into(),
            token: GATEWAY_TOKEN.into(),
            tools: vec!["get_task".into(), "add_task_comment".into()],
        }),
        skills: None,
        github: None,
    }
}

/// A stand-in for `cursor-agent` that records its arguments, folder, a few
/// variables and its settings, then runs `body`.
struct FakeCursor {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    cwd: String,
    /// `GH_TOKEN` and `CURSOR_API_KEY`, as the fake saw them.
    env: String,
    config_dir: String,
    config: Value,
    /// The empty-folder run's MCP servers, if it had any.
    mcp: Option<Value>,
}

impl FakeCursor {
    fn new(body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-cursor-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             pwd > '{record}/cwd'\n\
             printf '%s|%s' \"$GH_TOKEN\" \"$CURSOR_API_KEY\" > '{record}/env'\n\
             printf '%s' \"$CURSOR_CONFIG_DIR\" > '{record}/config_dir'\n\
             cat \"$CURSOR_CONFIG_DIR/cli-config.json\" > '{record}/config'\n\
             if [ -f .cursor/mcp.json ]; then cat .cursor/mcp.json > '{record}/mcp'; fi\n\
             {body}\n"
        );
        install_script(folder.path(), "cursor-agent", &script);
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("cursor-agent")
    }

    fn call(&self) -> Call {
        let read = |name: &str| fs::read_to_string(self.folder.path().join(name));
        Call {
            args: read("args")
                .unwrap()
                .split('\0')
                .filter(|arg| !arg.is_empty())
                .map(String::from)
                .collect(),
            cwd: read("cwd").unwrap().trim().to_string(),
            env: read("env").unwrap(),
            config_dir: read("config_dir").unwrap(),
            config: serde_json::from_str(&read("config").unwrap()).unwrap(),
            mcp: read("mcp")
                .ok()
                .map(|mcp| serde_json::from_str(&mcp).unwrap()),
        }
    }
}

fn adapter(command: &Path) -> CursorAdapter {
    CursorAdapter::new(ToolOptions {
        version: Some("2026.11.01".into()),
        env: vec![
            ("PATH".into(), std::env::var_os("PATH").unwrap_or_default()),
            ("GH_TOKEN".into(), "gho_machine0123456789".into()),
            ("CURSOR_API_KEY".into(), "key_cursor0123456789".into()),
        ],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(command)
    })
}

fn run(fake: &FakeCursor, kind: &str) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(&fake.command())
        .run(&manifest(kind), &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

#[test]
fn answers_in_an_empty_folder_with_no_edits_or_commands_and_only_the_kviqi_tools() {
    let fake = FakeCursor::new(&reply_with(SUCCESS, 0));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(result.usage, Some(json!({"duration_ms": 1234})));
    assert_eq!(events.first().unwrap().1["tool"], json!("cursor"));
    assert_eq!(events.last().unwrap().0, "run.completed");

    let call = fake.call();
    assert_eq!(
        call.args[..call.args.len() - 1],
        [
            "--print",
            "--output-format",
            "json",
            "--sandbox",
            "enabled",
            "--trust",
            "--workspace",
            call.cwd.as_str(),
            "--approve-mcps",
            "--model",
            "sonnet-4",
        ]
    );
    let prompt = call.args.last().unwrap();
    assert!(prompt.starts_with("You are Cursa, an agent working on a task in kviqi"));
    assert!(prompt.ends_with("Request: What should we do first?"));
    assert_eq!(call.env, "|key_cursor0123456789");
    assert_eq!(
        call.config_dir, call.cwd,
        "the settings are in the run's own folder"
    );
    assert_eq!(
        call.config,
        json!({
            "version": 1,
            "editor": {"vimMode": false},
            "permissions": {
                "allow": ["Mcp(kviqi:get_task)", "Mcp(kviqi:add_task_comment)"],
                "deny": ["Write(**)", "Shell(*)"],
            },
            "approvalMode": "allowlist",
            "sandbox": {"mode": "enabled", "networkAccess": false},
        })
    );
    assert_eq!(
        call.mcp,
        Some(json!({"mcpServers": {"kviqi": {
            "url": "https://kviqi.example.com/mcp/agents",
            "headers": {"Authorization": format!("Bearer {GATEWAY_TOKEN}")},
        }}}))
    );
    assert!(
        fs::read_dir(&call.cwd).is_err(),
        "the folder, with the token, is removed"
    );
}

#[test]
fn a_general_agent_may_fetch_web_pages() {
    let fake = FakeCursor::new(&reply_with(SUCCESS, 0));

    run(&fake, "general");

    assert_eq!(
        fake.call().config["permissions"]["allow"][0],
        json!("WebFetch(*)")
    );
}

#[test]
fn reports_cursor_s_error_or_the_end_of_stderr() {
    let failed = FakeCursor::new(&reply_with(
        r#"{"type":"result","subtype":"error","is_error":true,"result":"Usage limit reached."}"#,
        1,
    ));
    let (result, events) = run(&failed, "general");
    assert_eq!(result.error_code.as_deref(), Some("cursor_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Usage limit reached."})
    );

    let crashed = FakeCursor::new("echo 'Authentication required' >&2\nexit 1");
    let (result, events) = run(&crashed, "general");
    assert_eq!(result.error_code.as_deref(), Some("cursor_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Authentication required"})
    );
}

#[test]
fn codes_in_the_worktree_without_the_kviqi_tools() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeCursor::new(&format!(
        "echo fixed > login.txt\n{}",
        reply_with(SUCCESS, 0)
    ));
    let mut manifest = manifest("coding");
    manifest.context = Some(json!({
        "task": {"public_id": "tsk0000001", "title": "Fix the login", "description": "It times out."},
        "repository": {
            "public_id": "rep0000001",
            "name": "acme/web",
            "clone_url": origin.url(),
            "default_branch": "main",
            "setup_commands": [],
            "test_commands": ["npm test"],
        },
        "branch": "kviqi/tsk0000001",
    }));
    let adapter = CursorAdapter::new(ToolOptions {
        env: origin.env(),
        gh: gh.into(),
        data_dir: Some(data.path().to_path_buf()),
        ..adapter(&fake.command()).options
    });
    let (emit, events) = collect_events();

    let result = adapter.run(&manifest, &emit, &CancelToken::new()).unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(
        result.pull_request_url.as_deref(),
        Some("https://github.com/acme/web/pull/8")
    );
    let call = fake.call();
    assert!(
        call.cwd.ends_with("worktrees/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert!(!call.args.contains(&"--approve-mcps".to_string()));
    assert_eq!(call.mcp, None);
    assert_eq!(
        call.config["permissions"],
        json!({
            "allow": ["Read(**)", "Write(**)"],
            "deny": ["Write(.git)", "Write(.git/**)", "Write(.cursor/**)"],
        })
    );
    assert!(!Path::new(&call.config_dir).starts_with(&call.cwd));
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn plans_in_a_read_only_checkout_without_the_kviqi_tools() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeCursor::new(&format!(
        "echo planned > plan.txt\n{}",
        reply_with(SUCCESS, 0)
    ));
    let mut manifest = manifest("coding");
    manifest.context = Some(json!({
        "task": {"public_id": "tsk0000001", "title": "Fix the login", "description": "It times out."},
        "repository": {
            "public_id": "rep0000001",
            "name": "acme/web",
            "clone_url": origin.url(),
            "default_branch": "main",
            "setup_commands": [],
            "test_commands": ["npm test"],
        },
        "plan": {"branch": "kviqi/tsk0000001"},
    }));
    let adapter = CursorAdapter::new(ToolOptions {
        env: origin.env(),
        gh: gh.into(),
        data_dir: Some(data.path().to_path_buf()),
        ..adapter(&fake.command()).options
    });
    let (emit, events) = collect_events();

    let result = adapter.run(&manifest, &emit, &CancelToken::new()).unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.pull_request_url, None);
    let call = fake.call();
    assert!(
        call.cwd.ends_with("plans/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert_eq!(call.mcp, None);
    assert_eq!(
        call.config["permissions"],
        json!({ "allow": ["Read(**)"], "deny": ["Write(**)"] })
    );
    let prompt = call.args.last().unwrap();
    assert!(prompt.contains("You are planning this task"), "{prompt}");
    assert!(prompt.contains("End with the plan itself, in Markdown."));
    assert!(!data.path().join("gh-calls").exists(), "gh was run");
    assert_eq!(origin.git_in_origin(&["branch", "--list", "kviqi/*"]), "");
}

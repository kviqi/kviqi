//! The adapter against a fake `agy`: a shell script that records how it was
//! called, its settings and its MCP servers, then answers.

use std::fs;
use std::path::{Path, PathBuf};
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunGatewayData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::{Value, json};

use super::*;
use crate::temp_dir::TempDir;
use crate::test_support::{
    Origin, as_planning, collect_events, fake_gh, has_git, install_script, reply_with,
};
use crate::types::AgentAdapter;

const GATEWAY_TOKEN: &str = "gw0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0";
const SERVER: &str = "https://kviqi.example.com";
const SUCCESS: &str = r#"{"event":"init","conversation_id":"c1","init":{"cwd":"/tmp","tools":[],"permission_mode":"request-review"}}
{"event":"step_update","step_update":{"conversation_id":"c1","step_index":2,"state":"DONE","step_type":"agent_response","text_delta":"Start with the timeout."}}
{"event":"result","result":{"conversation_id":"c1","status":"SUCCESS","response":"Start with the timeout.","duration_seconds":1.4,"num_turns":1,"usage":{"input_tokens":300,"output_tokens":4,"total_tokens":304}}}"#;

fn manifest(kind: &str) -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent: json!({"tool": "antigravity", "kind": kind, "name": "Aggie", "model": "gemini-3.8-flash-high"}),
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

/// A stand-in for `agy` that records its arguments, folder, stdin, the
/// settings file it was given and the folder's MCP servers, then runs `body`.
struct FakeAgy {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    cwd: String,
    stdin: Value,
    settings_path: String,
    settings: Value,
    /// The empty-folder run's MCP servers, if it had any.
    mcp: Option<Value>,
}

impl FakeAgy {
    fn new(body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-agy-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             pwd > '{record}/cwd'\n\
             cat > '{record}/stdin'\n\
             while [ \"$#\" -gt 0 ]; do\n\
               if [ \"$1\" = --settings ]; then printf '%s' \"$2\" > '{record}/settings_path'; cat \"$2\" > '{record}/settings'; fi\n\
               shift\n\
             done\n\
             if [ -f .agents/mcp_config.json ]; then cat .agents/mcp_config.json > '{record}/mcp'; fi\n\
             {body}\n"
        );
        install_script(folder.path(), "agy", &script);
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("agy")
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
            stdin: serde_json::from_str(&read("stdin").unwrap()).unwrap(),
            settings_path: read("settings_path").unwrap(),
            settings: serde_json::from_str(&read("settings").unwrap()).unwrap(),
            mcp: read("mcp")
                .ok()
                .map(|mcp| serde_json::from_str(&mcp).unwrap()),
        }
    }
}

fn adapter(command: &Path) -> AntigravityAdapter {
    AntigravityAdapter::new(ToolOptions {
        version: Some("1.5.27".into()),
        env: vec![
            ("PATH".into(), std::env::var_os("PATH").unwrap_or_default()),
            ("GH_TOKEN".into(), "gho_machine0123456789".into()),
        ],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(command)
    })
}

fn run(fake: &FakeAgy, kind: &str) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(&fake.command())
        .run(&manifest(kind), &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

/// A coding manifest for `acme/web` at `origin`'s URL, on `kviqi/tsk0000001`.
fn repository_manifest(origin: &Origin) -> RunManifestData {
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
    manifest
}

fn repository_adapter(fake: &FakeAgy, origin: &Origin, data: &Path) -> AntigravityAdapter {
    AntigravityAdapter::new(ToolOptions {
        env: origin.env(),
        gh: fake_gh(data, "").into(),
        data_dir: Some(data.to_path_buf()),
        ..adapter(&fake.command()).options
    })
}

#[test]
fn answers_in_an_empty_folder_with_no_edits_commands_or_web_and_only_the_kviqi_tools() {
    let fake = FakeAgy::new(&reply_with(SUCCESS, 0));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(
        result.usage,
        Some(json!({"tokens": {"input_tokens": 300, "output_tokens": 4, "total_tokens": 304}}))
    );
    assert_eq!(events.first().unwrap().1["tool"], json!("antigravity"));
    assert_eq!(events.last().unwrap().0, "run.completed");

    let call = fake.call();
    assert_eq!(
        call.args,
        [
            "--input-format",
            "stream-json",
            "--output-format",
            "stream-json",
            "--disable-slash-commands",
            "--settings",
            call.settings_path.as_str(),
            "--model",
            "gemini-3.8-flash-high",
        ]
    );
    assert_eq!(call.stdin["event"], json!("user"));
    let prompt = call.stdin["message"]["content"].as_str().unwrap();
    assert!(prompt.starts_with("You are Aggie, an agent working on a task in kviqi"));
    assert!(prompt.ends_with("Request: What should we do first?"));
    assert_eq!(
        call.settings,
        json!({
            "toolPermission": "request-review",
            "enableTerminalSandbox": false,
            "allowNonWorkspaceAccess": false,
            "artifactReviewPolicy": "always-proceed",
            "permissions": {
                "allow": ["mcp(kviqi/get_task)", "mcp(kviqi/add_task_comment)"],
                "deny": [
                    "read_url(*)",
                    "execute_url(*)",
                    "download_url(*)",
                    "write_file(*)",
                    "command(*)",
                ],
            },
        })
    );
    assert_eq!(
        call.mcp,
        Some(json!({"mcpServers": {"kviqi": {
            "serverUrl": "https://kviqi.example.com/mcp/agents",
            "headers": {"Authorization": format!("Bearer {GATEWAY_TOKEN}")},
            "enabledTools": ["get_task", "add_task_comment"],
        }}}))
    );
    assert!(
        fs::read_dir(&call.cwd).is_err(),
        "the folder, with the token, is removed"
    );
}

#[test]
fn a_general_agent_may_read_the_web() {
    let fake = FakeAgy::new(&reply_with(SUCCESS, 0));

    run(&fake, "general");

    let permissions = &fake.call().settings["permissions"];
    assert_eq!(permissions["allow"][0], json!("read_url(*)"));
    assert_eq!(permissions["deny"], json!(["write_file(*)", "command(*)"]));
}

#[test]
fn reports_antigravity_s_error() {
    let fake = FakeAgy::new(&reply_with(
        r#"{"event":"result","result":{"conversation_id":"","status":"ERROR","response":"","error":"quota exhausted for this plan"}}"#,
        3,
    ));

    let (result, events) = run(&fake, "general");

    assert_eq!(result.error_code.as_deref(), Some("antigravity_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "quota exhausted for this plan"})
    );
}

#[test]
fn reports_the_error_agy_prints_to_stderr_or_the_end_of_stderr() {
    let with_error = FakeAgy::new(
        "echo 'notice: something' >&2\necho 'AGY_ERROR: {\"message\":\"authentication required\"}' >&2\nexit 3",
    );
    let (result, events) = run(&with_error, "general");
    assert_eq!(result.error_code.as_deref(), Some("antigravity_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "authentication required"})
    );

    let crashed = FakeAgy::new("echo 'Segmentation fault' >&2\nexit 139");
    let (_, events) = run(&crashed, "general");
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Segmentation fault"})
    );
}

#[test]
fn codes_in_the_worktree_with_its_listed_commands_and_without_the_kviqi_tools() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let fake = FakeAgy::new(&format!(
        "echo fixed > login.txt\n{}",
        reply_with(SUCCESS, 0)
    ));
    let manifest = repository_manifest(&origin);
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &origin, data.path())
        .run(&manifest, &emit, &CancelToken::new())
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    let call = fake.call();
    assert!(
        call.cwd.ends_with("worktrees/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert!(call.args.ends_with(&[
        "--mode".into(),
        "accept-edits".into(),
        "--model".into(),
        "gemini-3.8-flash-high".into(),
    ]));
    assert_eq!(call.mcp, None);
    assert_eq!(
        call.settings["permissions"],
        json!({
            "allow": [
                "command(git status)",
                "command(git diff)",
                "command(git diff --staged)",
                "command(npm test)",
            ],
            "deny": [
                "read_url(*)",
                "execute_url(*)",
                "download_url(*)",
                format!("write_file({}/.git)", call.cwd),
                format!("write_file({}/.agents)", call.cwd),
            ],
        })
    );
    assert!(!Path::new(&call.settings_path).starts_with(&call.cwd));
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn plans_in_a_read_only_checkout_without_edits() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let fake = FakeAgy::new(&reply_with(SUCCESS, 0));
    let manifest = as_planning(repository_manifest(&origin));
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &origin, data.path())
        .run(&manifest, &emit, &CancelToken::new())
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    let call = fake.call();
    assert!(
        call.cwd.ends_with("plans/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert!(!call.args.contains(&"--mode".to_string()));
    assert_eq!(call.mcp, None);
    assert_eq!(
        call.settings["permissions"],
        json!({
            "allow": ["command(git status)"],
            "deny": ["read_url(*)", "execute_url(*)", "download_url(*)", "write_file(*)"],
        })
    );
    let prompt = call.stdin["message"]["content"].as_str().unwrap();
    assert!(prompt.contains("You are planning this task"), "{prompt}");
}

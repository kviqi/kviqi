//! The adapter against a fake `qwen`: a shell script that records how it was
//! called and the settings it was given, then answers.

use std::fs;
use std::path::{Path, PathBuf};
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunGatewayData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::{Value, json};

use super::*;
use crate::temp_dir::TempDir;
use crate::test_support::{
    Origin, answer_pr_view, as_planning, collect_events, fake_gh, gh_calls, has_git,
    install_script, reply_with,
};
use crate::types::AgentAdapter;

const GATEWAY_TOKEN: &str = "gw0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0";
const SERVER: &str = "https://kviqi.example.com";
const SUCCESS: &str = r#"[
{"type":"system","subtype":"session_start","session_id":"s1","model":"qwen3.7-plus"},
{"type":"assistant","message":{"content":[{"type":"text","text":"Thinking."}]}},
{"type":"result","subtype":"success","is_error":false,"duration_ms":900,"result":"Start with the timeout.","usage":{"input_tokens":50,"output_tokens":10}}
]"#;

fn manifest(kind: &str) -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent: json!({"tool": "qwen", "kind": kind, "name": "Qiu", "model": "qwen3.7-plus"}),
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

/// A stand-in for `qwen` that records its arguments, stdin, folder and run
/// settings file, then runs `body`.
struct FakeQwen {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    stdin: String,
    cwd: String,
    settings: Value,
}

impl FakeQwen {
    fn new(body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-qwen-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             cat > '{record}/stdin'\n\
             pwd > '{record}/cwd'\n\
             cat \"$QWEN_CODE_SYSTEM_SETTINGS_PATH\" > '{record}/settings'\n\
             {body}\n"
        );
        install_script(folder.path(), "qwen", &script);
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("qwen")
    }

    fn call(&self) -> Call {
        let read = |name: &str| fs::read_to_string(self.folder.path().join(name)).unwrap();
        Call {
            args: read("args")
                .split('\0')
                .filter(|arg| !arg.is_empty())
                .map(String::from)
                .collect(),
            stdin: read("stdin"),
            cwd: read("cwd").trim().to_string(),
            settings: serde_json::from_str(&read("settings")).unwrap(),
        }
    }
}

fn adapter(command: &Path) -> QwenAdapter {
    QwenAdapter::new(ToolOptions {
        env: vec![
            ("PATH".into(), std::env::var_os("PATH").unwrap_or_default()),
            ("DASHSCOPE_API_KEY".into(), "sk-0123456789abcdef".into()),
        ],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(command)
    })
}

fn run(fake: &FakeQwen, kind: &str) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(&fake.command())
        .run(&manifest(kind), &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

#[test]
fn answers_in_an_empty_folder_with_no_edits_or_commands_and_only_the_kviqi_tools() {
    let fake = FakeQwen::new(&reply_with(SUCCESS, 0));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(
        result.usage,
        Some(json!({"duration_ms": 900, "tokens": {"input_tokens": 50, "output_tokens": 10}}))
    );
    assert_eq!(events.first().unwrap().1["tool"], json!("qwen"));

    let call = fake.call();
    assert_eq!(
        call.args,
        ["--output-format", "json", "--model", "qwen3.7-plus"]
    );
    assert!(
        call.stdin
            .starts_with("You are Qiu, an agent working on a task in kviqi")
    );
    assert!(call.stdin.ends_with("Request: What should we do first?"));
    assert_eq!(
        call.settings["tools"],
        json!({"core": [], "exclude": ["write_file", "edit", "run_shell_command"]})
    );
    assert_eq!(
        call.settings["permissions"],
        json!({
            "allow": ["mcp__kviqi__get_task", "mcp__kviqi__add_task_comment"],
            "deny": ["Write", "Edit", "Bash"],
        })
    );
    assert_eq!(
        call.settings["mcpServers"]["kviqi"]["headers"],
        json!({"Authorization": format!("Bearer {GATEWAY_TOKEN}")})
    );
    assert_eq!(
        call.settings["context"]["fileName"],
        json!("KVIQI-RUN-NO-CONTEXT.md")
    );
}

#[test]
fn a_general_agent_may_search_and_read_the_web() {
    let fake = FakeQwen::new(&reply_with(SUCCESS, 0));

    run(&fake, "general");

    assert_eq!(
        fake.call().settings["tools"]["core"],
        json!(["web_fetch", "web_search"])
    );
}

#[test]
fn reports_qwen_s_error_or_the_end_of_stderr() {
    let failed = FakeQwen::new(&reply_with(
        r#"[{"type":"result","subtype":"error","is_error":true,"result":"Invalid API key."}]"#,
        1,
    ));
    let (result, events) = run(&failed, "general");
    assert_eq!(result.error_code.as_deref(), Some("qwen_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Invalid API key."})
    );

    let crashed = FakeQwen::new("echo 'No auth type is selected' >&2\nexit 1");
    let (result, events) = run(&crashed, "general");
    assert_eq!(result.error_code.as_deref(), Some("qwen_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "No auth type is selected"})
    );
}

#[test]
fn refuses_the_logins_kviqi_does_not_run_agents_on() {
    for (env, says) in [
        (
            vec![("DASHSCOPE_API_KEY", "sk-sp-0123456789abcdef")],
            "Coding Plan key",
        ),
        (
            vec![
                ("OPENAI_API_KEY", "sk-0123456789abcdef"),
                (
                    "OPENAI_BASE_URL",
                    "https://coding-intl.dashscope.aliyuncs.com/v1",
                ),
            ],
            "doesn't run agents on Alibaba's Coding Plan",
        ),
        (vec![], "doesn't run agents on Qwen Code's account login"),
    ] {
        let fake = FakeQwen::new(&reply_with(SUCCESS, 0));
        let adapter = QwenAdapter::new(ToolOptions {
            env: env
                .iter()
                .map(|(name, value)| ((*name).into(), (*value).into()))
                .collect(),
            ..adapter(&fake.command()).options
        });
        let (emit, events) = collect_events();

        let result = adapter
            .run(&manifest("general"), &emit, &CancelToken::default())
            .unwrap();

        assert_eq!(
            result.error_code.as_deref(),
            Some("provider_not_allowed"),
            "{says}"
        );
        let message = events.lock().unwrap().last().unwrap().1["message"].clone();
        assert!(message.as_str().unwrap().contains(says), "{message}");
        assert!(!fake.folder.path().join("args").exists(), "qwen never ran");
    }
}

/// A coding or review manifest for `acme/web` at `origin`'s URL.
fn repository_manifest(kind: &str, origin: &Origin) -> RunManifestData {
    let mut manifest = manifest(kind);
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
        "pull_request": {"number": 7, "url": "https://github.com/acme/web/pull/7", "title": "Fix the login"},
    }));
    manifest
}

fn repository_adapter(fake: &FakeQwen, gh: &Path, origin: &Origin, data: &Path) -> QwenAdapter {
    let mut env = origin.env();
    env.push(("DASHSCOPE_API_KEY".into(), "sk-0123456789abcdef".into()));
    QwenAdapter::new(ToolOptions {
        env,
        gh: gh.into(),
        data_dir: Some(data.to_path_buf()),
        ..adapter(&fake.command()).options
    })
}

#[test]
fn codes_in_the_worktree_with_its_file_tools_and_listed_commands() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeQwen::new(&format!(
        "echo fixed > login.txt\n{}",
        reply_with(SUCCESS, 0)
    ));
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &gh, &origin, data.path())
        .run(
            &repository_manifest("coding", &origin),
            &emit,
            &CancelToken::new(),
        )
        .unwrap();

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
    assert_eq!(call.args[2..4], ["--approval-mode", "auto-edit"]);
    assert_eq!(
        call.settings["permissions"],
        json!({
            "allow": [
                "Read", "Grep", "Glob", "ListFiles", "Write", "Edit",
                "Bash(git status)", "Bash(git diff)", "Bash(git diff --staged)", "Bash(npm test)",
                "mcp__kviqi__get_task", "mcp__kviqi__add_task_comment",
            ],
            "deny": [],
        })
    );
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn reviews_with_only_git_status_and_the_changes_in_its_prompt() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let head = origin.push_pull_request("login.txt");
    answer_pr_view(
        data.path(),
        &json!({"state": "OPEN", "baseRefName": "main", "headRefOid": head}).to_string(),
    );
    let fake = FakeQwen::new(&reply_with(SUCCESS, 0));
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &gh, &origin, data.path())
        .run(
            &repository_manifest("code_review", &origin),
            &emit,
            &CancelToken::new(),
        )
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    let call = fake.call();
    assert!(call.cwd.ends_with("reviews/acme__web/7"), "{}", call.cwd);
    assert_eq!(
        call.settings["permissions"]["allow"],
        json!([
            "Read",
            "Grep",
            "Glob",
            "ListFiles",
            "Bash(git status)",
            "mcp__kviqi__get_task",
            "mcp__kviqi__add_task_comment",
        ])
    );
    assert_eq!(
        call.settings["permissions"]["deny"],
        json!(["Write", "Edit"])
    );
    assert!(
        call.stdin.contains("login.txt | 1 +"),
        "the diff is in the prompt"
    );
    let review = gh_calls(data.path())
        .into_iter()
        .find(|call| call[..2] == ["pr", "review"])
        .unwrap();
    assert!(
        review.contains(&"Start with the timeout.".to_string()),
        "{review:?}"
    );
}

#[test]
fn plans_on_the_default_branch_with_only_git_status_and_no_changes() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeQwen::new(&format!(
        "echo planned > plan.txt\n{}",
        reply_with(SUCCESS, 0)
    ));
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &gh, &origin, data.path())
        .run(
            &as_planning(repository_manifest("coding", &origin)),
            &emit,
            &CancelToken::new(),
        )
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.pull_request_url, None);
    let call = fake.call();
    assert!(
        call.cwd.ends_with("plans/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert!(!call.args.contains(&"--approval-mode".to_string()));
    assert_eq!(
        call.settings["permissions"],
        json!({
            "allow": [
                "Read", "Grep", "Glob", "ListFiles", "Bash(git status)",
                "mcp__kviqi__get_task", "mcp__kviqi__add_task_comment",
            ],
            "deny": ["Write", "Edit"],
        })
    );
    assert!(call.stdin.contains("on its default branch main"));
    assert!(
        call.stdin
            .contains("The only command you may run is `git status`.\n")
    );
    assert!(!call.stdin.contains("as `git diff`"), "{}", call.stdin);
    assert_eq!(gh_calls(data.path()), Vec::<Vec<String>>::new());
    assert_eq!(origin.git_in_origin(&["branch", "--list", "kviqi/*"]), "");
}

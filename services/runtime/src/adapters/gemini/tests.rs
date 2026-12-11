//! The adapter against a fake `gemini`: a shell script that records how it was
//! called, then answers.

use std::fs;
use std::path::{Path, PathBuf};

use kviqi_api::generated::agent_runtime::RunGatewayData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::{Value, json};

use super::*;
use crate::adapters::run::RUN_DIR_PREFIX;
use crate::adapters::tool::ToolOptions;
use crate::temp_dir::TempDir;
use crate::test_support::{
    Origin, answer_pr_view, as_planning, collect_events, fake_gh, gh_calls, has_git,
    install_script, reply_with,
};
use crate::types::AgentAdapter;
use std::time::Duration;

const GATEWAY_TOKEN: &str = "gw0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0";
const SERVER: &str = "https://kviqi.example.com";
const SUCCESS: &str = r#"{"response":"Start with the timeout.","stats":{"models":{"gemini-2.5-pro":{"tokens":{"total":120}}}}}"#;

fn manifest(kind: &str) -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent: json!({
            "tool": "gemini",
            "kind": kind,
            "name": "Gemma",
            "instructions": "Keep it short.",
            "model": "gemini-2.5-pro",
        }),
        context: Some(json!({
            "task": {"title": "Fix the login", "description": "It times out."},
        })),
        gateway: Some(RunGatewayData {
            path: "/mcp/agents".into(),
            token: GATEWAY_TOKEN.into(),
            tools: vec!["get_task".into(), "add_task_comment".into()],
        }),
        skills: None,
        github: None,
    }
}

/// A stand-in for `gemini` that records its arguments, stdin, folder and run
/// settings file, then runs `body`.
struct FakeGemini {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    stdin: String,
    cwd: String,
    settings: Value,
    settings_mode: String,
}

impl FakeGemini {
    fn new(body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-gemini-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             cat > '{record}/stdin'\n\
             pwd > '{record}/cwd'\n\
             cat \"$GEMINI_CLI_SYSTEM_SETTINGS_PATH\" > '{record}/settings'\n\
             stat -c %a \"$GEMINI_CLI_SYSTEM_SETTINGS_PATH\" > '{record}/settings_mode'\n\
             {body}\n"
        );
        install_script(folder.path(), "gemini", &script);
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("gemini")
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
            settings_mode: read("settings_mode").trim().to_string(),
        }
    }
}

fn adapter(command: &Path) -> GeminiAdapter {
    GeminiAdapter::new(ToolOptions {
        version: Some("0.68.0".into()),
        command: command.into(),
        env: vec![("PATH".into(), std::env::var_os("PATH").unwrap_or_default())],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(command)
    })
}

fn run(fake: &FakeGemini, kind: &str) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(&fake.command())
        .run(&manifest(kind), &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

#[test]
fn answers_in_an_empty_folder_with_only_the_kviqi_tools() {
    let fake = FakeGemini::new(&reply_with(SUCCESS, 0));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.state, AgentRunStatus::Succeeded);
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(
        result.usage,
        Some(json!({"tokens": {"models": {"gemini-2.5-pro": {"tokens": {"total": 120}}}}}))
    );
    assert_eq!(events.first().unwrap().0, "run.started");
    assert_eq!(events.last().unwrap().0, "run.completed");

    let call = fake.call();
    assert_eq!(
        call.args,
        [
            "--output-format=json",
            "--extensions=none",
            "--allowed-mcp-server-names=kviqi",
            "--model=gemini-2.5-pro",
        ]
    );
    assert!(call.cwd.contains(RUN_DIR_PREFIX), "{}", call.cwd);
    assert_eq!(
        fs::read_dir(&call.cwd).ok().map(|dir| dir.count()),
        None,
        "the folder is removed"
    );
    assert!(
        call.stdin
            .starts_with("You are Gemma, an agent working on a task in kviqi")
    );
    assert!(call.stdin.contains("Task: Fix the login"));
    assert!(call.stdin.ends_with("Request: What should we do first?"));

    assert_eq!(call.settings_mode, "600");
    assert_eq!(call.settings["tools"]["core"], json!([]));
    assert_eq!(call.settings["tools"]["allowed"], json!(["mcp_kviqi_*"]));
    assert_eq!(
        call.settings["tools"]["exclude"],
        json!(["run_shell_command", "write_file", "replace"])
    );
    assert_eq!(call.settings["mcp"]["allowed"], json!(["kviqi"]));
    assert_eq!(
        call.settings["mcpServers"]["kviqi"],
        json!({
            "httpUrl": "https://kviqi.example.com/mcp/agents",
            "headers": {"Authorization": format!("Bearer {GATEWAY_TOKEN}")},
            "includeTools": ["get_task", "add_task_comment"],
            "trust": true,
        })
    );
}

#[test]
fn a_general_agent_may_search_and_read_the_web() {
    let fake = FakeGemini::new(&reply_with(SUCCESS, 0));

    run(&fake, "general");

    assert_eq!(
        fake.call().settings["tools"]["core"],
        json!(["google_web_search", "web_fetch"])
    );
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

/// An adapter that keeps working copies in `data` and uses `gh`, with `origin`'s environment.
fn repository_adapter(fake: &FakeGemini, gh: &Path, origin: &Origin, data: &Path) -> GeminiAdapter {
    GeminiAdapter::new(ToolOptions {
        env: origin.env(),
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
    let fake = FakeGemini::new(&format!(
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
    assert!(call.args.contains(&"--approval-mode=auto_edit".to_string()));
    let tools = json!([
        "read_file",
        "read_many_files",
        "list_directory",
        "glob",
        "grep_search",
        "search_file_content",
        "write_file",
        "replace",
        "run_shell_command(git status)",
        "run_shell_command(git diff)",
        "run_shell_command(git diff --staged)",
        "run_shell_command(npm test)",
    ]);
    assert_eq!(call.settings["tools"]["core"], tools);
    let mut allowed = tools.as_array().unwrap().clone();
    allowed.push(json!("mcp_kviqi_*"));
    assert_eq!(call.settings["tools"]["allowed"], json!(allowed));
    assert_eq!(call.settings["tools"]["exclude"], json!([]));
    assert_eq!(
        call.settings["security"]["folderTrust"]["enabled"],
        json!(false)
    );
    assert!(call.stdin.contains(
        "The only commands you may run are these, exactly as written: `git status`, `git diff`, `git diff --staged`, `npm test`."
    ));
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn reviews_a_checkout_with_read_only_tools_and_posts_the_review() {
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
    let fake = FakeGemini::new(&reply_with(SUCCESS, 0));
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
    assert!(
        !call
            .args
            .iter()
            .any(|arg| arg.starts_with("--approval-mode"))
    );
    assert_eq!(
        call.settings["tools"]["core"],
        json!([
            "read_file",
            "read_many_files",
            "list_directory",
            "glob",
            "grep_search",
            "search_file_content",
            "run_shell_command(git status)",
        ]),
        "no git diff, whose --output could write anywhere"
    );
    assert!(
        call.stdin
            .contains("The only command you may run is `git status`.")
    );
    let changes = call
        .stdin
        .split("The pull request's changes, as `git diff`.")
        .nth(1)
        .expect("the changes are in the prompt");
    assert!(changes.contains("login.txt | 1 +"), "{changes}");
    assert!(changes.contains("+x"), "{changes}");
    assert_eq!(
        call.settings["tools"]["exclude"],
        json!(["write_file", "replace"])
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
fn reports_gemini_s_own_error() {
    let fake = FakeGemini::new(&reply_with(
        r#"{"response":"","error":{"type":"ApiError","message":"Permission denied on project acme-ai."},"stats":{}}"#,
        1,
    ));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.error_code.as_deref(), Some("gemini_error"));
    assert_eq!(
        events.last().unwrap(),
        &(
            "run.failed".to_string(),
            json!({"message": "Permission denied on project acme-ai."})
        )
    );
}

#[test]
fn reports_the_error_gemini_prints_to_stderr() {
    let fake = FakeGemini::new(
        "printf 'Warning: tools.exclude is deprecated.\\n{\\n  \"error\": {\\n    \"type\": \"FatalAuthenticationError\",\\n    \"message\": \"Please run the Gemini CLI in an interactive terminal to log in.\"\\n  }\\n}\\n' >&2\nexit 41",
    );

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.error_code.as_deref(), Some("gemini_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Please run the Gemini CLI in an interactive terminal to log in."})
    );
}

#[test]
fn reports_the_end_of_stderr_when_there_is_no_json() {
    let fake = FakeGemini::new("echo 'Please set an Auth method' >&2\nexit 41");

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.error_code.as_deref(), Some("gemini_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Please set an Auth method"})
    );
}

#[test]
fn a_missing_gemini_is_reported() {
    let (emit, events) = collect_events();

    let result = adapter(Path::new("/nonexistent/kviqi-no-gemini"))
        .run(&manifest("general"), &emit, &CancelToken::default())
        .unwrap();

    assert_eq!(result.error_code.as_deref(), Some("tool_not_found"));
    assert_eq!(
        events.lock().unwrap().last().unwrap().1,
        json!({"message": "Gemini CLI was not found on this machine."})
    );
}

#[test]
fn plans_on_the_task_branch_with_read_only_tools_and_its_changes_in_the_prompt() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    origin.push_files("kviqi/tsk0000001", &[("earlier.txt", "x")]);
    let task_head = origin.git_in_origin(&["rev-parse", "kviqi/tsk0000001"]);
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeGemini::new(&format!(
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
    assert!(
        !call
            .args
            .iter()
            .any(|arg| arg.starts_with("--approval-mode"))
    );
    assert_eq!(
        call.settings["tools"]["core"],
        json!([
            "read_file",
            "read_many_files",
            "list_directory",
            "glob",
            "grep_search",
            "search_file_content",
            "run_shell_command(git status)",
        ])
    );
    assert_eq!(
        call.settings["tools"]["exclude"],
        json!(["write_file", "replace"])
    );
    assert!(call.stdin.contains("on the task's branch kviqi/tsk0000001"));
    assert!(call.stdin.contains(
        "The only command you may run is `git status`. The branch's changes since the default branch are at the end of the task."
    ));
    let changes = call
        .stdin
        .split("The branch's changes since the default branch, as `git diff`.")
        .nth(1)
        .expect("the changes are in the prompt");
    assert!(changes.contains("earlier.txt | 1 +"), "{changes}");
    assert_eq!(gh_calls(data.path()), Vec::<Vec<String>>::new());
    assert_eq!(
        origin.git_in_origin(&["rev-parse", "kviqi/tsk0000001"]),
        task_head
    );
}

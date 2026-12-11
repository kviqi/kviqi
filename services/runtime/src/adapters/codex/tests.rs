//! The adapter against a fake `codex`: a shell script that records how it was
//! called, writes its last message where it was told, then prints its events.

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
/// What a finished `codex exec --json` prints.
const EVENTS: &str = r#"{"type":"thread.started","thread_id":"t1"}
{"type":"item.completed","item":{"id":"i1","type":"agent_message","text":"From the events."}}
{"type":"turn.completed","usage":{"input_tokens":100,"cached_input_tokens":20,"output_tokens":30}}"#;

fn manifest(kind: &str) -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent: json!({"tool": "codex", "kind": kind, "name": "Cody", "model": "gpt-5.5"}),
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

/// A stand-in for `codex` that records its arguments, stdin, folder and a
/// few variables, writes `answer` as its last message, then runs `body`.
/// Its folder also has a `bwrap`, so the sandbox looks installed.
struct FakeCodex {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    stdin: String,
    cwd: String,
    /// `GH_TOKEN`, `CODEX_API_KEY` and `KVIQI_GATEWAY_TOKEN`, as the fake saw them.
    env: String,
}

impl FakeCodex {
    fn new(answer: &str, body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-codex-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             cat > '{record}/stdin'\n\
             pwd > '{record}/cwd'\n\
             printf '%s|%s|%s' \"$GH_TOKEN\" \"$CODEX_API_KEY\" \"$KVIQI_GATEWAY_TOKEN\" > '{record}/env'\n\
             while [ $# -gt 0 ]; do\n\
               if [ \"$1\" = --output-last-message ]; then printf '%s' '{answer}' > \"$2\"; fi\n\
               shift\n\
             done\n\
             {body}\n"
        );
        install_script(folder.path(), "codex", &script);
        install_script(folder.path(), "bwrap", "#!/bin/sh\n");
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("codex")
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
            env: read("env"),
        }
    }

    /// `PATH` with this fake's folder first, so its `bwrap` is found.
    fn path(&self) -> (std::ffi::OsString, std::ffi::OsString) {
        let path = std::env::var_os("PATH").unwrap_or_default();
        let mut folders = vec![self.folder.path().to_path_buf()];
        folders.extend(std::env::split_paths(&path));
        ("PATH".into(), std::env::join_paths(folders).unwrap())
    }
}

fn adapter(fake: &FakeCodex) -> CodexAdapter {
    CodexAdapter::new(ToolOptions {
        version: Some("codex-cli 0.130.0".into()),
        env: vec![
            fake.path(),
            ("GH_TOKEN".into(), "gho_machine0123456789".into()),
            ("CODEX_API_KEY".into(), "sk-codex0123456789".into()),
        ],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(fake.command())
    })
}

fn run(fake: &FakeCodex, kind: &str) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(fake)
        .run(&manifest(kind), &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

/// The value after each `--config`.
fn settings(call: &Call) -> Vec<&str> {
    call.args
        .windows(2)
        .filter(|pair| pair[0] == "--config")
        .map(|pair| pair[1].as_str())
        .collect()
}

/// The value after `flag`.
fn value_of<'a>(call: &'a Call, flag: &str) -> Option<&'a str> {
    call.args
        .windows(2)
        .find(|pair| pair[0] == flag)
        .map(|pair| pair[1].as_str())
}

#[test]
fn answers_read_only_in_an_empty_folder_with_only_its_own_login_and_the_kviqi_tools() {
    let fake = FakeCodex::new("Start with the timeout.", &reply_with(EVENTS, 0));

    let (result, events) = run(&fake, "coding");

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(
        result.usage,
        Some(
            json!({"tokens": {"input_tokens": 100, "cached_input_tokens": 20, "output_tokens": 30}})
        )
    );
    assert_eq!(events.first().unwrap().1["tool"], json!("codex"));
    assert_eq!(events.last().unwrap().0, "run.completed");

    let call = fake.call();
    assert_eq!(
        call.args[..7],
        [
            "exec",
            "--json",
            "--ephemeral",
            "--skip-git-repo-check",
            "--ignore-user-config",
            "--ignore-rules",
            "--sandbox"
        ]
    );
    assert_eq!(value_of(&call, "--sandbox"), Some("read-only"));
    assert_eq!(value_of(&call, "--cd"), Some(call.cwd.as_str()));
    assert_eq!(value_of(&call, "--model"), Some("gpt-5.5"));
    assert_eq!(call.args.last().map(String::as_str), Some("-"));
    assert_eq!(
        settings(&call),
        [
            "approval_policy=\"never\"",
            "project_doc_max_bytes=0",
            "web_search=\"disabled\"",
            "sandbox_workspace_write.network_access=false",
            "sandbox_workspace_write.exclude_slash_tmp=true",
            "sandbox_workspace_write.exclude_tmpdir_env_var=true",
            "mcp_servers.kviqi.url=\"https://kviqi.example.com/mcp/agents\"",
            "mcp_servers.kviqi.bearer_token_env_var=\"KVIQI_GATEWAY_TOKEN\"",
            "mcp_servers.kviqi.enabled_tools=[\"get_task\",\"add_task_comment\"]",
            "mcp_servers.kviqi.default_tools_approval_mode=\"approve\"",
        ]
    );
    assert!(
        !call.args.iter().any(|arg| arg.contains(GATEWAY_TOKEN)),
        "the token is never on the command line"
    );
    assert_eq!(call.env, format!("|sk-codex0123456789|{GATEWAY_TOKEN}"));
    assert!(
        call.stdin
            .starts_with("You are Cody, an agent working on a task in kviqi")
    );
    assert!(call.stdin.ends_with("Request: What should we do first?"));
}

#[test]
fn a_general_agent_may_search_the_web() {
    let fake = FakeCodex::new("Found it.", &reply_with(EVENTS, 0));

    run(&fake, "general");

    assert!(settings(&fake.call()).contains(&"web_search=\"live\""));
}

#[test]
fn falls_back_to_the_last_agent_message() {
    let fake = FakeCodex::new("", &reply_with(EVENTS, 0));

    let (result, _) = run(&fake, "coding");

    assert_eq!(result.summary.as_deref(), Some("From the events."));
}

#[test]
fn reports_why_the_turn_failed_or_the_end_of_stderr() {
    let failed = FakeCodex::new(
        "",
        &reply_with(
            r#"{"type":"turn.failed","error":{"message":"You've hit your usage limit."}}"#,
            1,
        ),
    );
    let (result, events) = run(&failed, "general");
    assert_eq!(result.error_code.as_deref(), Some("codex_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "You've hit your usage limit."})
    );

    let crashed = FakeCodex::new("", "echo 'Not logged in. Run codex login.' >&2\nexit 1");
    let (result, events) = run(&crashed, "general");
    assert_eq!(result.error_code.as_deref(), Some("codex_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Not logged in. Run codex login."})
    );
}

#[cfg(target_os = "linux")]
#[test]
fn refuses_to_run_unsandboxed_without_bubblewrap() {
    let fake = FakeCodex::new("Hi", &reply_with(EVENTS, 0));
    fs::remove_file(fake.folder.path().join("bwrap")).unwrap();
    let adapter = CodexAdapter::new(ToolOptions {
        env: vec![("PATH".into(), fake.folder.path().into())],
        ..adapter(&fake).options
    });
    let (emit, _) = collect_events();

    let result = adapter
        .run(&manifest("general"), &emit, &CancelToken::default())
        .unwrap();

    assert_eq!(result.error_code.as_deref(), Some("tool_unsupported"));
    assert!(!fake.folder.path().join("args").exists(), "codex never ran");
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

/// An adapter that keeps working copies in `data` and uses `gh`, with
/// `origin`'s environment and the fake's `bwrap`.
fn repository_adapter(fake: &FakeCodex, gh: &Path, origin: &Origin, data: &Path) -> CodexAdapter {
    let mut env = origin.env();
    env.retain(|(name, _)| name != "PATH");
    env.push(fake.path());
    CodexAdapter::new(ToolOptions {
        env,
        gh: gh.into(),
        data_dir: Some(data.to_path_buf()),
        ..adapter(fake).options
    })
}

#[test]
fn codes_in_the_worktree_with_writes_only_there() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeCodex::new(
        "Fixed the timeout.",
        &format!("echo fixed > login.txt\n{}", reply_with(EVENTS, 0)),
    );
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
    assert_eq!(value_of(&call, "--sandbox"), Some("workspace-write"));
    assert!(
        call.stdin
            .contains("You may run commands, such as its tests, in a sandbox")
    );
    assert!(call.stdin.contains("Its test commands are `npm test`."));
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn reviews_a_read_only_checkout_and_posts_the_review() {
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
    let fake = FakeCodex::new("Looks good.", &reply_with(EVENTS, 0));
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
    assert_eq!(value_of(&call, "--sandbox"), Some("read-only"));
    let review = gh_calls(data.path())
        .into_iter()
        .find(|call| call[..2] == ["pr", "review"])
        .unwrap();
    assert!(review.contains(&"Looks good.".to_string()), "{review:?}");
}

#[test]
fn plans_in_a_read_only_checkout_and_publishes_nothing() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeCodex::new(
        "Change the timeout in login.rs.",
        &format!("echo planned > plan.txt\n{}", reply_with(EVENTS, 0)),
    );
    let (emit, events) = collect_events();

    let result = repository_adapter(&fake, &gh, &origin, data.path())
        .run(
            &as_planning(repository_manifest("coding", &origin)),
            &emit,
            &CancelToken::new(),
        )
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(
        result.summary.as_deref(),
        Some("Change the timeout in login.rs.")
    );
    assert_eq!(result.pull_request_url, None);
    let call = fake.call();
    assert!(
        call.cwd.ends_with("plans/acme__web/tsk0000001"),
        "{}",
        call.cwd
    );
    assert_eq!(value_of(&call, "--sandbox"), Some("read-only"));
    assert!(call.stdin.contains(
        "You are planning this task in a read-only git checkout of acme/web, on its default branch main"
    ));
    assert!(call.stdin.contains(
        "You may run read-only commands, such as `git status`, `git diff --no-ext-diff --no-textconv refs/remotes/origin/main...HEAD`"
    ));
    assert!(
        call.stdin
            .contains("End with the plan itself, in Markdown.")
    );
    assert_eq!(gh_calls(data.path()), Vec::<Vec<String>>::new());
    assert_eq!(origin.git_in_origin(&["branch", "--list", "kviqi/*"]), "");
}

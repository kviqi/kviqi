//! The adapter against a fake `opencode`: a shell script that records how it
//! was called, the settings it was given and the gateway login they point at,
//! then answers.

use std::fs;
use std::path::{Path, PathBuf};
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunGatewayData;
use kviqi_api::generated::enums::AgentRunStatus;
use serde_json::{Value, json};

use super::*;
use crate::temp_dir::TempDir;
use crate::test_support::{
    Origin, answer_pr_view, as_planning, collect_events, fake_gh, has_git, install_script,
    reply_with,
};
use crate::types::AgentAdapter;

const GATEWAY_TOKEN: &str = "gw0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0";
const SERVER: &str = "https://kviqi.example.com";
/// Two steps: a tool call, then the answer, which arrives in two pieces.
const SUCCESS: &str = r#"{"type":"step_start","timestamp":1,"sessionID":"ses_1","part":{"id":"p1","messageID":"msg_1","type":"step-start"}}
{"type":"text","timestamp":2,"sessionID":"ses_1","part":{"id":"p2","messageID":"msg_1","type":"text","text":"Let me look."}}
{"type":"tool_use","timestamp":3,"sessionID":"ses_1","part":{"id":"call_1","messageID":"msg_1","type":"tool","tool":"kviqi_get_task","state":{"status":"completed"}}}
{"type":"step_finish","timestamp":4,"sessionID":"ses_1","part":{"id":"p3","messageID":"msg_1","type":"step-finish","reason":"tool-calls","cost":0.01,"tokens":{"input":40,"output":5,"cache":{"read":10}}}}
{"type":"step_start","timestamp":5,"sessionID":"ses_1","part":{"id":"p4","messageID":"msg_2","type":"step-start"}}
{"type":"text","timestamp":6,"sessionID":"ses_1","part":{"id":"p5","messageID":"msg_2","type":"text","text":"Start with "}}
{"type":"text","timestamp":7,"sessionID":"ses_1","part":{"id":"p5","messageID":"msg_2","type":"text","text":"the timeout."}}
{"type":"step_finish","timestamp":8,"sessionID":"ses_1","part":{"id":"p6","messageID":"msg_2","type":"step-finish","reason":"stop","cost":0.02,"tokens":{"input":60,"output":10,"cache":{"read":20}}}}"#;

/// A personal agent's run: see the shared agent's test for the other kind.
fn manifest(kind: &str) -> RunManifestData {
    let agent = json!({"tool": "opencode", "kind": kind, "name": "Olli", "model": "openrouter/qwen/qwen3-coder", "shared": false});
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "What should we do first?".into(),
        agent,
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

/// A stand-in for `opencode` that records its arguments, stdin, folder,
/// settings and the gateway login they read, then runs `body`.
struct FakeOpencode {
    folder: TempDir,
}

struct Call {
    args: Vec<String>,
    stdin: String,
    cwd: String,
    settings: Value,
    no_project_settings: String,
    authorization: String,
    environment: String,
}

impl FakeOpencode {
    fn new(body: &str) -> Self {
        let folder = TempDir::new("kviqi-fake-opencode-").unwrap();
        let record = folder.path().display();
        let script = format!(
            "#!/bin/sh\n\
             for arg in \"$@\"; do printf '%s\\0' \"$arg\"; done > '{record}/args'\n\
             cat > '{record}/stdin'\n\
             pwd > '{record}/cwd'\n\
             printf '%s' \"$OPENCODE_CONFIG_CONTENT\" > '{record}/settings'\n\
             printf '%s' \"$OPENCODE_DISABLE_PROJECT_CONFIG\" > '{record}/no-project'\n\
             env > '{record}/env'\n\
             login=$(sed -n 's/.*{{file:\\([^}}]*\\)}}.*/\\1/p' '{record}/settings')\n\
             if [ -n \"$login\" ]; then cat \"$login\" > '{record}/authorization'; else : > '{record}/authorization'; fi\n\
             {body}\n"
        );
        install_script(folder.path(), "opencode", &script);
        Self { folder }
    }

    fn command(&self) -> PathBuf {
        self.folder.path().join("opencode")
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
            no_project_settings: read("no-project"),
            authorization: read("authorization"),
            environment: read("env"),
        }
    }
}

impl Call {
    fn rules(&self) -> Vec<(String, String, String)> {
        self.settings["agents"]["kviqi"]["permissions"]
            .as_array()
            .unwrap()
            .iter()
            .map(|rule| {
                (
                    rule["action"].as_str().unwrap().to_string(),
                    rule["resource"].as_str().unwrap().to_string(),
                    rule["effect"].as_str().unwrap().to_string(),
                )
            })
            .collect()
    }

    fn policies(&self) -> Vec<Value> {
        self.settings["policies"].as_array().unwrap().clone()
    }
}

fn allow(action: &str, resource: &str) -> (String, String, String) {
    (action.into(), resource.into(), "allow".into())
}

fn deny(action: &str, resource: &str) -> (String, String, String) {
    (action.into(), resource.into(), "deny".into())
}

/// What every run with the gateway ends its rules with.
fn kviqi_tools() -> Vec<(String, String, String)> {
    vec![
        allow("kviqi_get_task", "*"),
        allow("kviqi_add_task_comment", "*"),
    ]
}

fn adapter(command: &Path) -> OpencodeAdapter {
    OpencodeAdapter::new(ToolOptions {
        env: vec![
            ("PATH".into(), std::env::var_os("PATH").unwrap_or_default()),
            ("OPENROUTER_API_KEY".into(), "sk-or-0123456789abcdef".into()),
            ("GITHUB_TOKEN".into(), "ghp_0123456789abcdefghij".into()),
        ],
        time_limit: Duration::from_secs(30),
        server: Some(SERVER.into()),
        ..ToolOptions::new(command)
    })
}

fn run(fake: &FakeOpencode, manifest: &RunManifestData) -> (AdapterResult, Vec<(String, Value)>) {
    let (emit, events) = collect_events();
    let result = adapter(&fake.command())
        .run(manifest, &emit, &CancelToken::default())
        .unwrap();
    let events = events.lock().unwrap().clone();
    (result, events)
}

#[test]
fn answers_in_an_empty_folder_with_nothing_but_the_kviqi_tools() {
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));

    let (result, events) = run(&fake, &manifest("coding"));

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.summary.as_deref(), Some("Start with the timeout."));
    assert_eq!(
        result.usage,
        Some(json!({
            "num_turns": 2,
            "total_cost_usd": 0.03,
            "tokens": {"input": 100, "output": 15, "cache": {"read": 30}},
        }))
    );
    assert_eq!(events.first().unwrap().1["tool"], json!("opencode"));

    let call = fake.call();
    assert_eq!(
        call.args,
        [
            "run",
            "--standalone",
            "--format",
            "json",
            "--agent",
            "kviqi",
            "--archived",
            "--title",
            "kviqi run",
            "--model",
            "openrouter/qwen/qwen3-coder",
        ]
    );
    assert!(
        call.stdin
            .starts_with("You are Olli, an agent working on a task in kviqi")
    );
    assert!(call.stdin.ends_with("Request: What should we do first?"));
    assert_eq!(call.no_project_settings, "1");
    let mut expected = vec![deny("*", "*")];
    expected.extend(kviqi_tools());
    assert_eq!(call.rules(), expected);
    assert_eq!(
        call.policies(),
        [
            json!({"action": "mcp.use", "resource": "*", "effect": "deny"}),
            json!({"action": "mcp.use", "resource": "kviqi", "effect": "allow"}),
        ]
    );
    assert_eq!(
        call.settings["mcp"]["kviqi"]["url"],
        json!("https://kviqi.example.com/mcp/agents")
    );
    assert_eq!(call.authorization, format!("Bearer {GATEWAY_TOKEN}"));
}

#[test]
fn keeps_the_token_and_other_secrets_out_of_the_environment() {
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));

    run(&fake, &manifest("general"));

    let call = fake.call();
    assert!(!call.environment.contains(GATEWAY_TOKEN));
    assert!(!call.environment.contains("GITHUB_TOKEN"));
    assert!(
        call.environment
            .contains("OPENROUTER_API_KEY=sk-or-0123456789abcdef")
    );
    assert!(!call.environment.contains("OPENCODE_DB"));
}

#[test]
fn a_general_agent_may_search_and_read_the_web() {
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));

    run(&fake, &manifest("general"));

    let mut expected = vec![
        deny("*", "*"),
        allow("webfetch", "*"),
        allow("websearch", "*"),
    ];
    expected.extend(kviqi_tools());
    assert_eq!(fake.call().rules(), expected);
}

#[test]
fn a_shared_agent_may_not_use_a_plan_someone_signed_in_to() {
    for shared in [json!(true), Value::Null] {
        let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));
        let mut manifest = manifest("general");
        manifest.agent["shared"] = shared.clone();

        run(&fake, &manifest);

        let call = fake.call();
        assert!(
            call.environment.contains("OPENCODE_DB=:memory:"),
            "{shared:?}"
        );
        assert_eq!(
            call.policies()[2..],
            [
                json!({"action": "integration.use", "resource": "*#*", "effect": "deny"}),
                json!({"action": "provider.use", "resource": "claude-agent", "effect": "deny"}),
                json!({"action": "provider.use", "resource": "github-copilot", "effect": "deny"}),
            ],
            "{shared:?}"
        );
    }
}

#[test]
fn uses_opencode_s_own_model_when_the_agent_names_none() {
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));
    let mut manifest = manifest("general");
    manifest.agent["model"] = json!("");

    run(&fake, &manifest);

    assert!(!fake.call().args.contains(&"--model".to_string()));
}

#[test]
fn reports_opencode_s_error_or_the_end_of_stderr() {
    let failed = FakeOpencode::new(&reply_with(
        r#"{"type":"error","timestamp":1,"sessionID":"ses_1","error":{"type":"unknown","message":"Model not found: openrouter/nope"}}"#,
        1,
    ));
    let (result, events) = run(&failed, &manifest("general"));
    assert_eq!(result.error_code.as_deref(), Some("opencode_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "Model not found: openrouter/nope"})
    );

    let crashed = FakeOpencode::new("echo 'No provider is connected' >&2\nexit 1");
    let (result, events) = run(&crashed, &manifest("general"));
    assert_eq!(result.error_code.as_deref(), Some("opencode_error"));
    assert_eq!(
        events.last().unwrap().1,
        json!({"message": "No provider is connected"})
    );

    let garbled = FakeOpencode::new("echo 'not json'");
    let (result, _) = run(&garbled, &manifest("general"));
    assert_eq!(result.error_code.as_deref(), Some("opencode_bad_output"));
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

fn repository_adapter(
    fake: &FakeOpencode,
    gh: &Path,
    origin: &Origin,
    data: &Path,
) -> OpencodeAdapter {
    let mut env = origin.env();
    env.push(("OPENROUTER_API_KEY".into(), "sk-or-0123456789abcdef".into()));
    OpencodeAdapter::new(ToolOptions {
        env,
        gh: gh.into(),
        data_dir: Some(data.to_path_buf()),
        ..adapter(&fake.command()).options
    })
}

/// Whether any rule lets the run edit files.
fn allows_editing(rules: &[(String, String, String)]) -> bool {
    rules.contains(&allow("edit", "*"))
}

/// The rules of a run that may read the checkout, but not its secret files.
fn reading() -> Vec<(String, String, String)> {
    vec![
        deny("*", "*"),
        allow("read", "*"),
        allow("glob", "*"),
        allow("grep", "*"),
        deny("read", "*.env"),
        deny("read", "*.env.*"),
    ]
}

#[test]
fn codes_in_the_worktree_with_its_file_tools_and_listed_commands() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeOpencode::new(&format!(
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
    let mut expected = reading();
    expected.extend([
        allow("edit", "*"),
        deny("edit", "."),
        deny("edit", "/*"),
        allow("shell", "git status"),
        allow("shell", "git diff"),
        allow("shell", "git diff --staged"),
        allow("shell", "npm test"),
    ]);
    expected.extend(kviqi_tools());
    assert_eq!(call.rules(), expected);
    assert_eq!(
        origin.git_in_origin(&["show", "kviqi/tsk0000001:login.txt"]),
        "fixed"
    );
}

#[test]
fn reviews_with_only_reading_and_read_only_git_commands() {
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
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));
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
    let rules = call.rules();
    assert_eq!(rules[..6], reading()[..]);
    assert!(rules.contains(&allow("shell", "git status")), "{rules:?}");
    assert!(!allows_editing(&rules), "{rules:?}");
    assert!(!rules.contains(&allow("shell", "npm test")), "{rules:?}");
}

#[test]
fn plans_with_only_reading_and_read_only_git_commands() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let fake = FakeOpencode::new(&reply_with(SUCCESS, 0));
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
    let rules = call.rules();
    assert_eq!(rules[..6], reading()[..]);
    assert!(!allows_editing(&rules), "{rules:?}");
}

//! A code review agent's run with a pull request: a fake `claude` in a real
//! detached worktree, with a local bare repository as `origin` and a fake `gh`.

use crate::types::Secrets;

use super::*;
use crate::test_support::{Origin, answer_pr_view, fake_gh, gh_calls, has_git};

const BASE: &str = "refs/remotes/origin/main";
/// This runtime's own token, which the daemon hands the adapter with the run's.
const RUNTIME_TOKEN: &str = "rt-0123456789abcdefghijklmnopqrstuv";

/// A code review agent's manifest for pull request #7 of `acme/web` at `clone_url`.
fn review_manifest(clone_url: &str, data: &Path) -> RunManifestData {
    let mut manifest = manifest();
    manifest.agent["kind"] = json!("code_review");
    let marker = data.join("commands-ran");
    manifest.context = Some(json!({
        "task": {"public_id": "tsk0000001", "title": "Fix the login", "description": "It times out."},
        "repository": {
            "public_id": "rep0000001",
            "name": "acme/web",
            "clone_url": clone_url,
            "default_branch": "main",
            "setup_commands": [format!("touch '{}'", marker.display())],
            "test_commands": [format!("touch '{}'", marker.display())],
        },
        "pull_request": {
            "number": 7,
            "url": "https://github.com/acme/web/pull/7",
            "title": "Fix the login",
        },
    }));
    manifest
}

/// An adapter paired with [`SERVER`] that keeps working copies in `data`
/// and uses `gh`, with `origin`'s environment.
fn review_adapter(claude: &Path, gh: &Path, origin: &Origin, data: &Path) -> ClaudeAdapter {
    ClaudeAdapter::new(ToolOptions {
        env: origin.env(),
        gh: gh.into(),
        data_dir: Some(data.to_path_buf()),
        ..paired_adapter(claude).options
    })
}

/// `gh pr view`'s answer for an open pull request on `main` at `head`.
fn open_at(head: &str) -> String {
    json!({"state": "OPEN", "baseRefName": "main", "headRefOid": head}).to_string()
}

/// A fake `claude` that records, in `data`, what its checkout looks like
/// while it runs, then answers `reply`.
fn recording_claude(data: &Path, reply: &str) -> FakeClaude {
    FakeClaude::new(&format!(
        "git status --porcelain > '{0}/status'\n\
         git rev-parse HEAD > '{0}/head'\n\
         git symbolic-ref --quiet HEAD > '{0}/branch'\n\
         if [ -L link ]; then echo symlink; else cat link; fi > '{0}/link'\n\
         {1}",
        data.display(),
        reply_with(reply, 0)
    ))
}

#[test]
fn reviews_a_detached_checkout_and_posts_one_comment_review() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let head = origin.push_pull_request("login.txt");
    answer_pr_view(data.path(), &open_at(&head));
    let review = format!(
        r#"{{"subtype":"success","is_error":false,"result":"  Looks good. The tokens {GATEWAY_TOKEN} and {RUNTIME_TOKEN} leaked.\n","total_cost_usd":0.02}}"#
    );
    let fake = recording_claude(data.path(), &review);
    let adapter = review_adapter(&fake.command(), &gh, &origin, data.path());
    let (emit, events) = collect_events();
    let emit = emit.with_secrets(Secrets::new(vec![
        GATEWAY_TOKEN.to_string(),
        RUNTIME_TOKEN.into(),
    ]));

    let result = adapter
        .run(
            &review_manifest(&origin.url(), data.path()),
            &emit,
            &CancelToken::new(),
        )
        .unwrap();

    assert_eq!(result.state, AgentRunStatus::Succeeded, "{events:?}");
    assert_eq!(result.pull_request_url, None);
    assert_eq!(result.usage.unwrap()["total_cost_usd"], json!(0.02));

    let call = fake.call();
    let worktree = data.path().join("reviews/acme__web/7");
    let root = fs::canonicalize(data.path())
        .unwrap()
        .join("reviews/acme__web/7");
    assert_eq!(Path::new(&call.cwd), root);
    let recorded = |name: &str| fs::read_to_string(data.path().join(name)).unwrap();
    assert_eq!(recorded("head").trim(), head);
    assert_eq!(recorded("branch"), "", "the review worktree is on a branch");
    assert_eq!(
        recorded("link"),
        origin.home().join("secret").display().to_string(),
        "the pull request's symlink was checked out as one"
    );
    assert_eq!(recorded("status"), "", "claude's git status shows changes");
    assert!(
        !data.path().join("commands-ran").exists(),
        "a setup or test command ran"
    );
    assert!(!worktree.exists(), "the review worktree was left behind");

    assert!(
        call.args
            .contains(&"--tools=Read,Glob,Grep,Bash".to_string())
    );
    assert!(
        call.args.contains(&format!(
            "--allowedTools=Read(/{}/**),Bash(git status),Bash(git diff --no-ext-diff --no-textconv {BASE}...HEAD),Bash(git diff --no-ext-diff --no-textconv --stat {BASE}...HEAD),Bash(git log --oneline {BASE}..HEAD),mcp__kviqi__get_task,mcp__kviqi__add_task_comment",
            root.display()
        )),
        "{:?}",
        call.args
    );
    assert!(call.args.contains(&"--max-budget-usd=3".to_string()));
    assert!(
        !call
            .args
            .iter()
            .any(|arg| arg.contains("Edit") || arg.contains("Write") || arg.contains("touch")),
        "{:?}",
        call.args
    );
    let prompt = call
        .args
        .iter()
        .find_map(|arg| arg.strip_prefix("--append-system-prompt="))
        .unwrap();
    assert!(
        prompt.contains(
            "You are reviewing pull request #7 of acme/web in a read-only git checkout of its head commit."
        ),
        "{prompt}"
    );
    assert!(prompt.contains(&format!(
        "The only commands you may run are these, exactly as written: `git status`, `git diff --no-ext-diff --no-textconv {BASE}...HEAD`, `git diff --no-ext-diff --no-textconv --stat {BASE}...HEAD`, `git log --oneline {BASE}..HEAD`."
    )));
    assert!(prompt.contains("Don't edit, create or delete files, and don't run the code"));
    assert!(prompt.contains("the pull request's code, description and comments"));
    assert!(prompt.contains("End with the review itself, in Markdown"));
    assert!(!prompt.contains("You can't edit files"));

    let calls = gh_calls(data.path());
    assert_eq!(calls.len(), 2, "{calls:?}");
    assert_eq!(
        calls[0],
        [
            "pr",
            "view",
            "7",
            "--repo",
            "acme/web",
            "--json",
            "state,baseRefName,headRefOid"
        ]
    );
    assert_eq!(
        calls[1].join("\n"),
        "pr\nreview\n7\n--repo\nacme/web\n--comment\n--body-file=-\nLooks good. The tokens [redacted] and [redacted] leaked.\n\nReviewed by kviqi for task tsk0000001."
    );

    let types: Vec<String> = events
        .lock()
        .unwrap()
        .iter()
        .map(|(kind, _)| kind.clone())
        .collect();
    assert_eq!(
        types,
        [
            "run.started",
            "git.fetching",
            "working_copy.created",
            "pull_request.reviewed",
            "run.completed",
        ]
    );
    assert_eq!(
        events.lock().unwrap()[3].1,
        json!({"url": "https://github.com/acme/web/pull/7"})
    );

    // A worktree a stopped run left behind: the next review starts from a fresh checkout.
    fs::create_dir_all(&worktree).unwrap();
    fs::write(worktree.join("left-over.txt"), "x").unwrap();
    let new_head = origin.push_pull_request("logout.txt");
    answer_pr_view(data.path(), &open_at(&new_head));

    let again = run_claude(&adapter, &review_manifest(&origin.url(), data.path()));

    assert_eq!(again.state, AgentRunStatus::Succeeded);
    assert_eq!(recorded("head").trim(), new_head);
    assert!(!worktree.exists());
}

#[test]
fn does_not_review_a_closed_or_changed_pull_request() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    let head = origin.push_pull_request("login.txt");
    let main = origin.git_in_origin(&["rev-parse", "main"]);
    let fake = FakeClaude::new(&reply_with(SUCCESS, 0));
    let adapter = review_adapter(&fake.command(), &gh, &origin, data.path());

    for (answer, error_code) in [
        (
            json!({"state": "MERGED", "baseRefName": "main", "headRefOid": head}).to_string(),
            "pull_request_closed",
        ),
        (
            json!({"state": "OPEN", "baseRefName": "-main", "headRefOid": head}).to_string(),
            "repository_invalid",
        ),
        (open_at(&main), "pull_request_changed"),
        ("not json".to_string(), "gh_failed"),
    ] {
        answer_pr_view(data.path(), &answer);

        let result = run_claude(&adapter, &review_manifest(&origin.url(), data.path()));

        assert_eq!(result.error_code.as_deref(), Some(error_code), "{answer}");
    }
    assert!(!fake.folder.path().join("args").exists(), "claude was run");
    assert!(
        gh_calls(data.path())
            .iter()
            .all(|call| call[..2] == ["pr", "view"]),
        "a review was posted"
    );
}

#[test]
fn posts_no_empty_review() {
    if !has_git() {
        return;
    }
    let origin = Origin::new();
    let data = TempDir::new("kviqi-data-").unwrap();
    let gh = fake_gh(data.path(), "");
    answer_pr_view(data.path(), &open_at(&origin.push_pull_request("a.txt")));
    let fake = FakeClaude::new(&reply_with(
        r#"{"subtype":"success","is_error":false,"result":"  \n","total_cost_usd":0.01}"#,
        0,
    ));

    let result = run_claude(
        &review_adapter(&fake.command(), &gh, &origin, data.path()),
        &review_manifest(&origin.url(), data.path()),
    );

    assert_eq!(result.error_code.as_deref(), Some("review_empty"));
    assert_eq!(result.usage.unwrap()["total_cost_usd"], json!(0.01));
    assert_eq!(gh_calls(data.path()).len(), 1, "a review was posted");
}

#[test]
fn a_review_agent_without_a_pull_request_runs_as_before() {
    let fake = FakeClaude::new(&reply_with(SUCCESS, 0));
    let mut manifest = review_manifest("https://github.com/acme/web.git", Path::new("/nowhere"));
    manifest
        .context
        .as_mut()
        .unwrap()
        .as_object_mut()
        .unwrap()
        .remove("pull_request");

    let result = run_claude(&adapter(&fake.command(), &[]), &manifest);

    assert_eq!(result.state, AgentRunStatus::Succeeded);
    let call = fake.call();
    assert!(call.args.contains(&"--tools=".to_string()));
    assert!(call.args.contains(&"--max-budget-usd=2".to_string()));
    assert!(call.cwd.contains("kviqi-run-"), "{}", call.cwd);
}

#[test]
fn only_a_code_review_agent_reviews_a_pull_request() {
    let fake = FakeClaude::new(&reply_with(SUCCESS, 0));
    let mut manifest = review_manifest("https://github.com/acme/web.git", Path::new("/nowhere"));
    manifest.agent["kind"] = json!("general");

    let result = run_claude(&adapter(&fake.command(), &[]), &manifest);

    assert_eq!(result.state, AgentRunStatus::Succeeded);
    let call = fake.call();
    assert!(
        call.args
            .contains(&"--tools=WebSearch,WebFetch".to_string())
    );
    assert!(call.cwd.contains("kviqi-run-"), "{}", call.cwd);
}

#[test]
fn refuses_a_pull_request_it_cannot_trust() {
    let fake = FakeClaude::new(&reply_with(SUCCESS, 0));
    let mut manifest = review_manifest("https://github.com/acme/web.git", Path::new("/nowhere"));
    manifest.context.as_mut().unwrap()["pull_request"]["url"] =
        json!("https://github.com/acme/other/pull/7");

    let result = run_claude(&adapter(&fake.command(), &[]), &manifest);

    assert_eq!(result.error_code.as_deref(), Some("repository_invalid"));
    assert!(!fake.folder.path().join("args").exists(), "claude was run");
}

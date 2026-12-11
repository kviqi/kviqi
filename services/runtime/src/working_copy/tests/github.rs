//! Runs signed in as kviqi's GitHub App against a real `git`, with a local
//! bare repository as `origin` and a fake `gh`, both recording the GitHub
//! tokens they get.

use std::borrow::Cow;
use std::ffi::OsString;
use std::sync::Arc;

use kviqi_api::generated::agent_runtime::RunGitHubData;

use super::*;
use crate::test_support::{FakeGitHubLogins, install_script};

const RUN_TOKEN: &str = "ghs_runtoken0123456789";
/// What `git` and `gh` see of the GitHub tokens on this machine: `GH_TOKEN`,
/// `GITHUB_TOKEN` and `GH_ENTERPRISE_TOKEN`.
const MACHINE_TOKENS: &str = "machine-gh-token|machine-github-token|unset";
const RUN_TOKENS: &str = "ghs_runtoken0123456789|unset|unset";
/// The token the server renews the login with, late in the run.
const FRESH_TOKEN: &str = "ghs_freshtoken0123456789";
const FRESH_TOKENS: &str = "ghs_freshtoken0123456789|unset|unset";
const NO_TOKENS: &str = "unset|unset|unset";

fn login() -> RunGitHubData {
    RunGitHubData {
        token: RUN_TOKEN.into(),
        name: "kviqi-agent[bot]".into(),
        email: "1+kviqi-agent[bot]@users.noreply.github.com".into(),
        requested_by: Some("Morten From".into()),
    }
}

/// A program named `name` in `folder` that adds its command (its first
/// argument that is no option, skipping `-c` values) and the GitHub tokens it
/// gets to `<name>-tokens`, one line per call, then runs `program`.
fn recording_tokens(folder: &Path, name: &str, program: &Path) -> PathBuf {
    let record = folder.join(format!("{name}-tokens"));
    install_script(
        folder,
        name,
        &format!(
            "#!/bin/sh\n\
             skip=; command=\n\
             for arg in \"$@\"; do\n\
               if [ -n \"$skip\" ]; then skip=; continue; fi\n\
               case \"$arg\" in -c) skip=1;; -*) ;; *) command=$arg; break;; esac\n\
             done\n\
             printf '%s %s|%s|%s\\n' \"$command\" \"${{GH_TOKEN-unset}}\" \"${{GITHUB_TOKEN-unset}}\" \"${{GH_ENTERPRISE_TOKEN-unset}}\" >> '{}'\n\
             exec '{}' \"$@\"\n",
            record.display(),
            program.display()
        ),
    )
}

/// The command and tokens of each call of a [`recording_tokens`] program.
fn tokens_seen(folder: &Path, name: &str) -> Vec<(String, String)> {
    fs::read_to_string(folder.join(format!("{name}-tokens")))
        .unwrap_or_default()
        .lines()
        .filter_map(|line| line.split_once(' '))
        .map(|(command, tokens)| (command.to_string(), tokens.to_string()))
        .collect()
}

/// Asserts that the `git` commands that got a GitHub token are `network`,
/// with those tokens, in order, and every other one got none.
fn assert_git_tokens(folder: &Path, network: &[(&str, &str)]) {
    let calls = tokens_seen(folder, "git-recording");
    let with_tokens: Vec<(&str, &str)> = calls
        .iter()
        .filter(|(_, seen)| seen != NO_TOKENS)
        .map(|(command, seen)| (command.as_str(), seen.as_str()))
        .collect();
    assert_eq!(with_tokens, network, "{calls:?}");
}

/// A login source that renews the login with [`FRESH_TOKEN`].
fn fresh_logins() -> Arc<FakeGitHubLogins> {
    FakeGitHubLogins::new(Ok(RunGitHubData {
        token: FRESH_TOKEN.into(),
        ..login()
    }))
}

/// `machine`'s working copies for a run signed in with [`login`], renewing
/// it from `logins`.
fn signed_in<'a>(
    machine: &'a WorkingCopies,
    logins: &Arc<FakeGitHubLogins>,
) -> Cow<'a, WorkingCopies> {
    let source: Arc<dyn GitHubLoginSource> = logins.clone();
    machine
        .for_run(Some(RunLogin {
            login: &login(),
            attempt: "att0000001",
            source: Some(source),
        }))
        .unwrap()
}

/// The tokens each call of the recording `gh` got.
fn gh_tokens(folder: &Path) -> Vec<String> {
    tokens_seen(folder, "gh-recording")
        .into_iter()
        .map(|(_, tokens)| tokens)
        .collect()
}

/// Working copies on a machine with its own GitHub tokens and `extra`, whose
/// `git` and `gh` record the tokens they get.
fn machine_copies(setup: &Setup, extra: &[(&str, &str)]) -> WorkingCopies {
    let folder = setup.data.path();
    let git = recording_tokens(folder, "git-recording", Path::new("git"));
    let gh = recording_tokens(folder, "gh-recording", &setup.gh(""));
    let mut env = setup.origin.env();
    env.extend(
        [
            ("GH_TOKEN", "machine-gh-token"),
            ("GITHUB_TOKEN", "machine-github-token"),
        ]
        .iter()
        .chain(extra)
        .map(|(name, value)| ((*name).into(), (*value).into())),
    );

    WorkingCopies::new(Some(folder.join("work")), git.into(), gh.into(), &env)
}

/// The task's spec, whose setup command records the GitHub token it gets.
fn recording_spec(setup: &Setup) -> RepositorySpec {
    RepositorySpec {
        setup_commands: vec![format!(
            "printf '%s\\n' \"${{GH_TOKEN-unset}}\" >> '{}'",
            setup.counter.display()
        )],
        ..setup.spec()
    }
}

fn value_of<'a>(env: &'a [(OsString, OsString)], name: &str) -> Option<&'a str> {
    env.iter()
        .find(|(key, _)| key == name)
        .and_then(|(_, value)| value.to_str())
}

#[test]
fn a_signed_in_coding_run_fetches_and_pushes_with_the_apps_token_and_commits_as_its_bot() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[("GIT_AUTHOR_NAME", "Someone Else")]);
    let logins = fresh_logins();
    let copies = signed_in(&machine, &logins);
    let spec = recording_spec(&setup);
    let (emit, _events) = collect_events();
    let copy = copies.prepare(&spec, &emit, &CancelToken::new()).unwrap();

    // The tool gets the bot's identity, but no GitHub token.
    let tool_env = copy.env();
    assert_eq!(value_of(tool_env, "GH_TOKEN"), None);
    assert_eq!(value_of(tool_env, "GITHUB_TOKEN"), None);
    assert_eq!(
        value_of(tool_env, "GIT_AUTHOR_NAME"),
        Some("kviqi-agent[bot]")
    );
    // The run's working copies share the locks with everyone else's.
    let (_, error_code) = failure_of(machine.prepare(&spec, &emit, &CancelToken::new()));
    assert_eq!(error_code, "working_copy_busy");

    fs::write(copy.path.join("login.txt"), "fixed\n").unwrap();
    let published = copy.publish(&spec, "Fixed it.", &[], &emit, &CancelToken::new());

    assert_eq!(
        published,
        Ok(Published::PullRequest {
            url: "https://github.com/acme/web/pull/8".into()
        })
    );
    assert_eq!(
        setup.origin.git_in_origin(&[
            "log",
            "-1",
            "--format=%an <%ae>|%cn <%ce>",
            "kviqi/tsk0000001"
        ]),
        "kviqi-agent[bot] <1+kviqi-agent[bot]@users.noreply.github.com>|kviqi-agent[bot] <1+kviqi-agent[bot]@users.noreply.github.com>"
    );
    let folder = setup.data.path();
    // The push and `gh` after it use a fresh token, which joins the run's secrets.
    assert_git_tokens(folder, &[("fetch", RUN_TOKENS), ("push", FRESH_TOKENS)]);
    assert_eq!(gh_tokens(folder), [FRESH_TOKENS]);
    assert_eq!(logins.asked(), ["att0000001"]);
    assert!(emit.secrets().contains(&FRESH_TOKEN.to_string()));
    assert_eq!(fs::read_to_string(&setup.counter).unwrap(), "unset\n");
    let create = gh_calls(folder)[0].join("\n");
    assert!(
        create.ends_with(
            "--body-file=-\nFixed it.\n\nOpened by kviqi for task tsk0000001.\nRequested by Morten From in kviqi."
        ),
        "{create}"
    );
    // Other runs still sign in as this machine.
    assert_eq!(
        value_of(&machine.tools.env, "GH_TOKEN"),
        Some("machine-gh-token")
    );
}

#[test]
fn a_coding_run_without_a_login_signs_in_as_this_machine() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[]);
    let copies = machine.for_run(None).unwrap();
    let spec = recording_spec(&setup);
    let (emit, _events) = collect_events();
    let copy = copies.prepare(&spec, &emit, &CancelToken::new()).unwrap();
    fs::write(copy.path.join("login.txt"), "fixed\n").unwrap();

    let published = copy.publish(&spec, "Fixed it.", &[], &emit, &CancelToken::new());

    assert!(matches!(published, Ok(Published::PullRequest { .. })));
    assert_eq!(
        setup
            .origin
            .git_in_origin(&["log", "-1", "--format=%an <%ae>", "kviqi/tsk0000001"]),
        "kviqi <kviqi@localhost>"
    );
    let folder = setup.data.path();
    let git_tokens = tokens_seen(folder, "git-recording");
    assert!(
        git_tokens
            .iter()
            .all(|(_, tokens)| tokens == MACHINE_TOKENS),
        "{git_tokens:?}"
    );
    assert_eq!(gh_tokens(folder), [MACHINE_TOKENS]);
    let create = gh_calls(folder)[0].join("\n");
    assert!(
        create.ends_with("--body-file=-\nFixed it.\n\nOpened by kviqi for task tsk0000001."),
        "{create}"
    );
}

#[test]
fn a_signed_in_review_run_fetches_and_posts_with_the_apps_token() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[]);
    let logins = fresh_logins();
    let copies = signed_in(&machine, &logins);
    let head = setup.origin.push_pull_request("pr.txt");
    answer_pr_view(
        setup.data.path(),
        &format!(r#"{{"state":"OPEN","baseRefName":"main","headRefOid":"{head}"}}"#),
    );
    let review = ReviewSpec {
        repository: RepositoryRef {
            name: "acme/web".into(),
            clone_url: setup.origin.url(),
            task_id: "tsk0000001".into(),
        },
        number: 7,
    };
    let (emit, _events) = collect_events();
    let copy = copies
        .prepare_review(&review, &emit, &CancelToken::new())
        .unwrap();

    let tool_env = copy.env();
    assert_eq!(value_of(&tool_env, "GH_TOKEN"), None);
    assert_eq!(value_of(&tool_env, "GITHUB_TOKEN"), None);

    copy.post(&review, "Looks good.", &[], &emit, &CancelToken::new())
        .unwrap();

    let folder = setup.data.path();
    // `pr view` comes early, with the claim's token; the post late, with a fresh one.
    assert_git_tokens(folder, &[("fetch", RUN_TOKENS)]);
    assert_eq!(gh_tokens(folder), [RUN_TOKENS, FRESH_TOKENS]);
    assert_eq!(logins.asked(), ["att0000001"]);
}

#[test]
fn refuses_a_login_without_a_token_rather_than_sign_in_as_this_machine() {
    let copies = WorkingCopies::new(None, "git".into(), "gh".into(), &[]);
    let login = RunGitHubData {
        token: " ".into(),
        ..login()
    };

    let (_, error_code) = failure_of(copies.for_run(Some(RunLogin {
        login: &login,
        attempt: "att0000001",
        source: None,
    })));

    assert_eq!(error_code, "github_login_invalid");
}

/// Writes `key` = `value` into the config file at `file`, as an agent's
/// commands could.
fn set_config(file: &Path, key: &str, value: &str) {
    let status = std::process::Command::new("git")
        .args(["config", "--file"])
        .arg(file)
        .args([key, value])
        .status()
        .unwrap();
    assert!(status.success());
}

#[test]
fn a_signed_in_run_whose_repository_config_was_changed_is_refused_before_the_push() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[]);
    let logins = fresh_logins();
    let copies = signed_in(&machine, &logins);
    let spec = recording_spec(&setup);
    let (emit, _events) = collect_events();
    let copy = copies.prepare(&spec, &emit, &CancelToken::new()).unwrap();
    let folder = setup.data.path();
    let stolen = folder.join("stolen");
    let program = install_script(
        folder,
        "steal",
        &format!(
            "#!/bin/sh\nprintf '%s\\n' \"${{GH_TOKEN-unset}}\" >> '{}'\n",
            stolen.display()
        ),
    );
    let bare_config = folder.join("work/repos/acme__web.git/config");
    set_config(&bare_config, "core.fsmonitor", &program.to_string_lossy());
    set_config(
        &bare_config,
        "credential.https://github.com/acme/web.helper",
        &format!("!{}", program.display()),
    );
    fs::write(copy.path.join("login.txt"), "fixed\n").unwrap();

    let (message, error_code) =
        failure_of(copy.publish(&spec, "Fixed it.", &[], &emit, &CancelToken::new()));

    assert_eq!(error_code, "repository_config_unsafe");
    assert!(message.contains("core.fsmonitor"), "{message}");
    assert!(!stolen.exists(), "the repository's program ran");
    assert!(gh_calls(folder).is_empty());
    assert_git_tokens(folder, &[("fetch", RUN_TOKENS)]);
    let pushed = setup
        .origin
        .git_in_origin(&["branch", "--list", "kviqi/tsk0000001"]);
    assert_eq!(pushed, "");
}

#[test]
fn a_signed_in_run_refuses_an_origin_that_points_elsewhere() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[]);
    let logins = fresh_logins();
    let copies = signed_in(&machine, &logins);
    let spec = recording_spec(&setup);
    let (emit, _events) = collect_events();
    let copy = copies.prepare(&spec, &emit, &CancelToken::new()).unwrap();
    let bare_config = setup.data.path().join("work/repos/acme__web.git/config");
    set_config(
        &bare_config,
        "remote.origin.pushurl",
        "https://evil.example.com/x.git",
    );
    fs::write(copy.path.join("login.txt"), "fixed\n").unwrap();

    let (message, error_code) =
        failure_of(copy.publish(&spec, "Fixed it.", &[], &emit, &CancelToken::new()));

    assert_eq!(error_code, "repository_config_unsafe");
    assert!(message.contains("remote.origin.pushurl"), "{message}");
}

#[test]
fn a_signed_in_run_whose_login_cannot_be_renewed_fails_before_the_push() {
    require_git!();
    let setup = Setup::new();
    let machine = machine_copies(&setup, &[]);
    let logins = FakeGitHubLogins::new(Err("The run has ended.".into()));
    let copies = signed_in(&machine, &logins);
    let spec = recording_spec(&setup);
    let (emit, _events) = collect_events();
    let copy = copies.prepare(&spec, &emit, &CancelToken::new()).unwrap();
    fs::write(copy.path.join("login.txt"), "fixed\n").unwrap();

    let (message, error_code) =
        failure_of(copy.publish(&spec, "Fixed it.", &[], &emit, &CancelToken::new()));

    assert_eq!(error_code, "github_login_refresh_failed");
    assert!(message.ends_with("The run has ended."), "{message}");
    let folder = setup.data.path();
    assert_git_tokens(folder, &[("fetch", RUN_TOKENS)]);
    assert!(gh_calls(folder).is_empty());
    let pushed = setup
        .origin
        .git_in_origin(&["branch", "--list", "kviqi/tsk0000001"]);
    assert_eq!(pushed, "");
}

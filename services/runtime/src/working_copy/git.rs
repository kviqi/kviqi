//! Runs `git`, `gh` and the setup commands, never through a shell except the
//! setup commands themselves, each with a time limit and cancelling.

use std::borrow::Cow;
use std::ffi::{OsStr, OsString};
use std::fmt;
use std::io;
use std::path::Path;
use std::process::Command;
use std::time::Duration;

use kviqi_api::generated::agent_runtime::RunGitHubData;

use super::NETWORK_TIME_LIMIT;
use super::safe_config::Remote;
use crate::cancel::CancelToken;
use crate::process::{self, Finished, Limits};
use crate::redact::{last_bytes, redact_with};

const MAX_OUTPUT_BYTES: usize = 10 * 1024 * 1024;
/// How much of the end of a failed command's output a message shows.
const MAX_MESSAGE_BYTES: usize = 2 * 1024;
/// Variables that would point `git` at another repository than the one asked for.
const GIT_LOCATION_VARIABLES: [&str; 5] = [
    "GIT_DIR",
    "GIT_WORK_TREE",
    "GIT_INDEX_FILE",
    "GIT_COMMON_DIR",
    "GIT_OBJECT_DIRECTORY",
];
/// Variables `gh` and `git` sign in to GitHub with. A run that signs in as
/// kviqi's GitHub App gets none of this machine's.
const GITHUB_TOKEN_VARIABLES: [&str; 4] = [
    "GH_TOKEN",
    "GITHUB_TOKEN",
    "GH_ENTERPRISE_TOKEN",
    "GITHUB_ENTERPRISE_TOKEN",
];
/// Variables that say who makes a commit. They win over `git`'s config.
const IDENTITY_VARIABLES: [&str; 4] = [
    "GIT_AUTHOR_NAME",
    "GIT_AUTHOR_EMAIL",
    "GIT_COMMITTER_NAME",
    "GIT_COMMITTER_EMAIL",
];

/// Why a step of a coding run stopped.
#[derive(Debug, PartialEq, Eq)]
pub enum StepError {
    /// The run was cancelled. Nothing is reported.
    Cancelled,
    /// Reported as a failed run with `message` and `error_code`.
    Failed {
        message: String,
        error_code: &'static str,
    },
}

impl StepError {
    pub fn failed(message: impl Into<String>, error_code: &'static str) -> Self {
        Self::Failed {
            message: message.into(),
            error_code,
        }
    }
}

/// How a command ended.
#[derive(Debug)]
pub struct Output {
    /// `None` when it was stopped by a signal.
    pub code: Option<i32>,
    pub stdout: String,
    pub stderr: String,
}

impl Output {
    pub fn success(&self) -> bool {
        self.code == Some(0)
    }

    /// The end of what it printed, without secrets, for a message or an event.
    pub fn tail(&self) -> String {
        let both = format!("{}\n{}", self.stdout.trim(), self.stderr.trim());
        let tail = last_bytes(both.trim(), MAX_MESSAGE_BYTES);
        redact_with(tail, &[]).into_owned()
    }
}

/// Turned off for every `git` command of a run signed in as kviqi's GitHub
/// App, whatever the repository's config says: programs `git` would run.
const SIGNED_IN_CONFIG: [&str; 4] = ["-c", "core.fsmonitor=false", "-c", "commit.gpgSign=false"];

/// What a `git` command gets besides its arguments.
#[derive(Clone, Copy, Default)]
pub struct Input<'a> {
    pub stdin: &'a str,
    /// Its whole environment, instead of [`Tools::env`].
    pub env: Option<&'a [(OsString, OsString)]>,
}

/// The `git` and `gh` to run, and the environment they get.
#[derive(Clone)]
pub struct Tools {
    pub git: OsString,
    pub gh: OsString,
    /// For `git` on this machine's files, the setup commands and the agent's
    /// tool: without variables that point `git` elsewhere, and with prompts off.
    pub env: Vec<(OsString, OsString)>,
    /// The run's token for kviqi's GitHub App, when it signs in as the app.
    /// Only `gh` and `git` that reaches GitHub get it: see [`Tools::network_env`].
    github_token: Option<OsString>,
}

/// Shows only the names of the environment variables: their values can be keys.
impl fmt::Debug for Tools {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        let env_names: Vec<_> = self.env.iter().map(|(name, _)| name).collect();

        f.debug_struct("Tools")
            .field("git", &self.git)
            .field("gh", &self.gh)
            .field("env_names", &env_names)
            .field("signed_in", &self.is_signed_in())
            .finish()
    }
}

impl Tools {
    pub fn new(git: OsString, gh: OsString, env: &[(OsString, OsString)]) -> Self {
        let env = env
            .iter()
            .filter(|(name, _)| !GIT_LOCATION_VARIABLES.iter().any(|known| name == known))
            .filter(|(name, _)| name != "GIT_TERMINAL_PROMPT" && name != "GH_PROMPT_DISABLED")
            .cloned()
            .chain([
                ("GIT_TERMINAL_PROMPT".into(), "0".into()),
                ("GH_PROMPT_DISABLED".into(), "1".into()),
            ])
            .collect::<Vec<_>>();

        Self {
            git,
            gh,
            env,
            github_token: None,
        }
    }

    /// These tools for a run that signs in to GitHub as `login`, kviqi's
    /// GitHub App, in place of your `gh` login. `gh`, and `git` when it
    /// reaches GitHub, get its token as `GH_TOKEN`, and none of this
    /// machine's. Commits, the agent's own included, are made as its name and
    /// email. `git` on this machine's files, the setup commands and the
    /// agent's tool never get the token.
    pub fn signed_in_as(&self, login: &RunGitHubData) -> Self {
        let is_replaced = |name: &OsString| {
            GITHUB_TOKEN_VARIABLES
                .iter()
                .chain(&IDENTITY_VARIABLES)
                .any(|known| name == known)
        };
        let identity = [
            ("GIT_AUTHOR_NAME", &login.name),
            ("GIT_AUTHOR_EMAIL", &login.email),
            ("GIT_COMMITTER_NAME", &login.name),
            ("GIT_COMMITTER_EMAIL", &login.email),
        ];
        let env: Vec<_> = self
            .env
            .iter()
            .filter(|(name, _)| !is_replaced(name))
            .cloned()
            .chain(
                identity
                    .into_iter()
                    .map(|(name, value)| (name.into(), value.into())),
            )
            .collect();

        Self {
            git: self.git.clone(),
            gh: self.gh.clone(),
            env,
            github_token: Some(login.token.clone().into()),
        }
    }

    /// These tools, signed in with `token`, a fresh token of the run's login
    /// for kviqi's GitHub App. The environment, and so the bot's name and
    /// email, stay as they are.
    pub fn with_github_token(&self, token: String) -> Self {
        Self {
            github_token: Some(token.into()),
            ..self.clone()
        }
    }

    /// Whether the run signs in as kviqi's GitHub App.
    pub fn is_signed_in(&self) -> bool {
        self.github_token.is_some()
    }

    /// For `gh` and `git` that reaches GitHub: [`Tools::env`], with the run's
    /// token as `GH_TOKEN` when it signs in as kviqi's GitHub App.
    fn network_env(&self) -> Cow<'_, [(OsString, OsString)]> {
        match &self.github_token {
            None => Cow::Borrowed(&self.env),
            Some(token) => {
                let mut env = self.env.clone();
                env.push(("GH_TOKEN".into(), token.clone()));
                Cow::Owned(env)
            }
        }
    }

    /// Runs `git` in `dir` on this machine's files, never with the run's
    /// GitHub token. It runs no hooks.
    pub fn git<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        self.run_git(dir, args, Input::default(), time_limit, cancel)
    }

    /// [`Tools::git`], failing with `what` and its output unless it succeeds.
    pub fn git_ok<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        what: &str,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        self.git_ok_with(dir, args, Input::default(), what, time_limit, cancel)
    }

    /// [`Tools::git_ok`], with `input`.
    pub fn git_ok_with<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        input: Input<'_>,
        what: &str,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        GIT.succeeded(self.run_git(dir, args, input, time_limit, cancel)?, what)
    }

    /// Runs `git` in `dir` to fetch from or push to `remote`, failing with
    /// `what` and its output unless it succeeds. It signs in to github.com
    /// through `gh`, with your login or the run's token. With the run's token,
    /// it runs only when the repository's config is safe: see
    /// [`Tools::refuse_unsafe_config`].
    pub fn git_network_ok<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        remote: &Remote<'_>,
        what: &str,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        GIT.succeeded(self.git_network(dir, args, remote, cancel)?, what)
    }

    /// [`Tools::git_network_ok`], with the output however it ends.
    pub fn git_network<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        remote: &Remote<'_>,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        self.refuse_unsafe_config(remote, cancel)?;
        let env = self.network_env();
        let input = Input {
            env: Some(&env),
            ..Input::default()
        };

        self.run_git(dir, args, input, NETWORK_TIME_LIMIT, cancel)
    }

    fn run_git<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        input: Input<'_>,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        let helper = format!(
            "credential.https://github.com.helper=!{} auth git-credential",
            shell_quote(&self.gh.to_string_lossy())
        );
        let mut command = self.command(&self.git, dir, input.env);
        command
            .args(["-c", "credential.https://github.com.helper="])
            .args(["-c", &helper])
            .args(["-c", "core.hooksPath=/dev/null"]);
        if self.is_signed_in() {
            command.args(SIGNED_IN_CONFIG);
        }
        command.args(args);

        GIT.run(command, input.stdin, time_limit, cancel)
    }

    /// Runs `gh` in `dir` with `stdin` as its input, failing with `what` and
    /// its output unless it succeeds.
    pub fn gh_ok<S: AsRef<OsStr>>(
        &self,
        dir: &Path,
        args: impl IntoIterator<Item = S>,
        stdin: &str,
        what: &str,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        let mut command = self.command(&self.gh, dir, Some(&self.network_env()));
        command.args(args);

        GH.succeeded(GH.run(command, stdin, time_limit, cancel)?, what)
    }

    /// Runs a setup command through `sh -c` in `dir`.
    pub fn shell(
        &self,
        dir: &Path,
        script: &str,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        let mut command = self.command(OsStr::new("sh"), dir, None);
        command.arg("-c").arg(script);
        let label = format!("The setup command `{script}`");

        Program {
            label: &label,
            not_found: &format!("{label} could not be run, as sh was not found."),
            not_found_code: "setup_failed",
            error_code: "setup_failed",
            hint: "",
        }
        .run(command, "", time_limit, cancel)
    }

    /// `program` in `dir`, with `env`, or else [`Tools::env`], as its whole environment.
    fn command(
        &self,
        program: &OsStr,
        dir: &Path,
        env: Option<&[(OsString, OsString)]>,
    ) -> Command {
        let mut command = process::command(program, env.unwrap_or(&self.env));
        command.current_dir(dir);
        command
    }
}

/// A program kviqi runs, and how its failures are reported.
struct Program<'a> {
    /// What messages call it.
    label: &'a str,
    not_found: &'a str,
    not_found_code: &'static str,
    error_code: &'static str,
    /// Added to the message when it fails.
    hint: &'a str,
}

const GIT: Program<'static> = Program {
    label: "git",
    not_found: "git was not found on this machine.",
    not_found_code: "git_not_found",
    error_code: "git_failed",
    hint: "",
};

const GH: Program<'static> = Program {
    label: "gh",
    not_found: "The GitHub CLI (gh) was not found on this machine. Install it and run: gh auth login",
    not_found_code: "gh_not_found",
    error_code: "gh_failed",
    hint: "\nIs gh signed in? Run: gh auth status",
};

impl Program<'_> {
    /// Runs `command` with `stdin` until it exits, however it exits.
    fn run(
        &self,
        command: Command,
        stdin: &str,
        time_limit: Duration,
        cancel: &CancelToken,
    ) -> Result<Output, StepError> {
        if cancel.is_cancelled() {
            return Err(StepError::Cancelled);
        }

        let finished = process::run(
            command,
            stdin.as_bytes(),
            Limits {
                time_limit,
                max_output_bytes: MAX_OUTPUT_BYTES,
                cancel: Some(cancel),
            },
        );

        match finished {
            Err(error) if error.kind() == io::ErrorKind::NotFound => {
                Err(StepError::failed(self.not_found, self.not_found_code))
            }
            Err(error) => Err(StepError::failed(
                format!("{} could not be run ({}).", self.label, error.kind()),
                self.error_code,
            )),
            Ok(Finished::Cancelled) => Err(StepError::Cancelled),
            Ok(Finished::Killed) => Err(StepError::failed(
                format!(
                    "{} took too long or printed too much, and was stopped.",
                    self.label
                ),
                self.error_code,
            )),
            Ok(Finished::Exited {
                status,
                stdout,
                stderr,
            }) => Ok(Output {
                code: status.code(),
                stdout: String::from_utf8_lossy(&stdout).into_owned(),
                stderr: String::from_utf8_lossy(&stderr).into_owned(),
            }),
        }
    }

    /// `output`, or a failure saying `what` failed, with its output.
    fn succeeded(&self, output: Output, what: &str) -> Result<Output, StepError> {
        if output.success() {
            return Ok(output);
        }

        Err(StepError::failed(
            format!("{what} failed: {}{}", output.tail(), self.hint),
            self.error_code,
        ))
    }
}

/// `args` for `git` on the worktree at `work_tree`, naming its admin folder
/// `git_dir` in the bare clone. So `git` never follows the worktree's `.git`
/// file, which a command run in the worktree could point elsewhere.
pub fn pinned<S: AsRef<OsStr>>(
    git_dir: &Path,
    work_tree: &Path,
    args: impl IntoIterator<Item = S>,
) -> Vec<OsString> {
    let mut git_dir_arg = OsString::from("--git-dir=");
    git_dir_arg.push(git_dir);
    let mut work_tree_arg = OsString::from("--work-tree=");
    work_tree_arg.push(work_tree);

    [git_dir_arg, work_tree_arg]
        .into_iter()
        .chain(args.into_iter().map(|arg| arg.as_ref().to_os_string()))
        .collect()
}

/// `text` in single quotes, for the one place `git` runs a shell: the
/// credential helper.
fn shell_quote(text: &str) -> String {
    format!("'{}'", text.replace('\'', r"'\''"))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn quotes_for_the_shell() {
        assert_eq!(shell_quote("gh"), "'gh'");
        assert_eq!(shell_quote("/a b/it's"), r"'/a b/it'\''s'");
    }

    #[test]
    fn leaves_out_variables_that_point_git_elsewhere_and_turns_prompts_off() {
        let tools = Tools::new(
            "git".into(),
            "gh".into(),
            &[
                ("GIT_DIR".into(), "/elsewhere".into()),
                ("GIT_TERMINAL_PROMPT".into(), "1".into()),
                ("HOME".into(), "/home/me".into()),
            ],
        );

        let names: Vec<_> = tools
            .env
            .iter()
            .map(|(name, value)| (name.to_str().unwrap(), value.to_str().unwrap()))
            .collect();
        assert_eq!(
            names,
            [
                ("HOME", "/home/me"),
                ("GIT_TERMINAL_PROMPT", "0"),
                ("GH_PROMPT_DISABLED", "1")
            ]
        );
    }

    #[test]
    fn a_run_signed_in_as_the_github_app_gives_its_token_only_to_network_commands() {
        let machine = Tools::new(
            "git".into(),
            "gh".into(),
            &[
                ("HOME".into(), "/home/me".into()),
                ("GH_TOKEN".into(), "machine-gh-token".into()),
                ("GITHUB_TOKEN".into(), "machine-github-token".into()),
                ("GIT_AUTHOR_NAME".into(), "Me".into()),
            ],
        );
        let login = RunGitHubData {
            token: "ghs_runtoken".into(),
            name: "kviqi-agent[bot]".into(),
            email: "1+kviqi-agent[bot]@users.noreply.github.com".into(),
            requested_by: None,
        };

        let run = machine.signed_in_as(&login);

        let pairs = |env: &[(OsString, OsString)]| -> Vec<String> {
            env.iter()
                .map(|(name, value)| {
                    format!("{}={}", name.to_string_lossy(), value.to_string_lossy())
                })
                .collect()
        };
        let identity = [
            "GIT_AUTHOR_NAME=kviqi-agent[bot]",
            "GIT_AUTHOR_EMAIL=1+kviqi-agent[bot]@users.noreply.github.com",
            "GIT_COMMITTER_NAME=kviqi-agent[bot]",
            "GIT_COMMITTER_EMAIL=1+kviqi-agent[bot]@users.noreply.github.com",
        ];
        let mut env = vec![
            "HOME=/home/me",
            "GIT_TERMINAL_PROMPT=0",
            "GH_PROMPT_DISABLED=1",
        ];
        env.extend(identity);
        assert_eq!(
            pairs(&run.env),
            env,
            "no token for local git, setup or the tool"
        );
        env.push("GH_TOKEN=ghs_runtoken");
        assert_eq!(pairs(&run.network_env()), env);
        assert_eq!(pairs(&machine.network_env()), pairs(&machine.env));
        assert!(run.is_signed_in() && !machine.is_signed_in());
    }
}

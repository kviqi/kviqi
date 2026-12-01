//! Runs `git`, `gh` and the setup commands, never through a shell except the
//! setup commands themselves, each with a time limit and cancelling.

use std::ffi::{OsStr, OsString};
use std::fmt;
use std::io;
use std::path::Path;
use std::process::Command;
use std::time::Duration;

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
    /// Without variables that point `git` elsewhere, and with prompts off.
    pub env: Vec<(OsString, OsString)>,
}

/// Shows only the names of the environment variables: their values can be keys.
impl fmt::Debug for Tools {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        let env_names: Vec<_> = self.env.iter().map(|(name, _)| name).collect();

        f.debug_struct("Tools")
            .field("git", &self.git)
            .field("gh", &self.gh)
            .field("env_names", &env_names)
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
            .collect();

        Self { git, gh, env }
    }

    /// Runs `git` in `dir`. It signs in to github.com with your `gh` login,
    /// and runs no hooks.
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
            .args(["-c", "core.hooksPath=/dev/null"])
            .args(args);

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
        let mut command = self.command(&self.gh, dir, None);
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
}

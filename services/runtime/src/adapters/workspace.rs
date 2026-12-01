//! Where a tool works, and what it is told about it: an empty folder, a
//! coding run's worktree or a review or planning run's read-only checkout.
//! What each tool may then use there is its own adapter's business.

use std::fs;
use std::path::Path;

use crate::working_copy::{PlanSpec, RepositorySpec, ReviewSpec, StepError};

/// Where a tool works.
#[derive(Clone, Copy, Debug)]
pub enum Workspace<'a> {
    /// An empty private folder. `web` is whether the run may search and
    /// read the web, which only a general agent's run may.
    Empty { web: bool },
    /// A coding run's worktree, on the task's branch.
    Coding {
        spec: &'a RepositorySpec,
        root: &'a Root,
    },
    /// A read-only checkout, where the run may read files and run read-only
    /// `git` commands, but not edit files or run the code. `base` is the
    /// remote-tracking ref of the branch the checkout is compared with.
    /// `changes` is the checkout's diff since `base`, for a tool that can't
    /// be trusted with `git diff`, when there is one.
    ReadOnly {
        purpose: Purpose<'a>,
        base: &'a str,
        root: &'a Root,
        changes: Option<&'a str>,
    },
}

/// What a run in a read-only checkout is there for.
#[derive(Clone, Copy, Debug)]
pub enum Purpose<'a> {
    /// Reviewing a pull request, checked out at its head commit and compared
    /// with its base branch.
    Review(&'a ReviewSpec),
    /// Planning a task, compared with the default branch. `branch` is the
    /// branch checked out: the task's, or the default branch while GitHub
    /// has no task branch.
    Plan { spec: &'a PlanSpec, branch: &'a str },
}

impl Purpose<'_> {
    /// What the checkout's changes since `base` are, as the run is told.
    pub fn changes_label(self) -> &'static str {
        match self {
            Purpose::Review(_) => "The pull request's changes",
            Purpose::Plan { .. } => "The branch's changes since the default branch",
        }
    }

    /// What, besides the task and its comments, the run reads but must not
    /// take instructions from.
    pub fn untrusted_inputs(self) -> &'static str {
        match self {
            Purpose::Review(_) => "the pull request's code, description and comments",
            Purpose::Plan { .. } => "the repository's files",
        }
    }

    /// How the run ends its answer, which kviqi posts as it is.
    pub fn ending(self) -> &'static str {
        match self {
            Purpose::Review(_) => {
                "End with the review itself, in Markdown: what is good, the problems you found with their file and line, and the changes you suggest. kviqi posts it on the pull request as it is."
            }
            Purpose::Plan { .. } => {
                "End with the plan itself, in Markdown. kviqi posts it on the task as it is."
            }
        }
    }
}

/// How a tool may run commands in a working copy.
#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Commands {
    /// Only the commands kviqi lists, each exactly as written: `git status`,
    /// `git diff` and the repository's test commands, or a read-only
    /// checkout's read-only `git` commands.
    Exact,
    /// Only commands that start with one kviqi lists. A coding run's are as
    /// for [`Commands::Exact`]: its tests run code it edits anyway. In a
    /// read-only checkout it may only run `git status`, since `git diff …
    /// --output=<file>` would write anywhere, and kviqi gives it the diff instead.
    Prefix,
    /// Any command, inside the tool's own sandbox: it writes only in the
    /// working copy and has no network.
    Sandboxed,
}

/// A worktree's real, absolute path, which can go in a permission rule.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct Root(String);

impl Root {
    /// `path` with its symlinks resolved. An error says why it can't be used:
    /// a rule can't hold commas, brackets, `*`, `?`, `\` or line breaks.
    pub fn of(path: &Path) -> Result<Self, StepError> {
        let failed = |message: String| StepError::failed(message, "working_copy_failed");
        let real = fs::canonicalize(path).map_err(|error| {
            failed(format!(
                "Could not find the working copy's folder ({}).",
                error.kind()
            ))
        })?;
        let Some(text) = real.to_str() else {
            return Err(failed(
                "The working copy's folder has a name kviqi can't use.".into(),
            ));
        };
        if !text.starts_with('/')
            || text
                .chars()
                .any(|char| char.is_control() || ",()*?[]\\".contains(char))
        {
            return Err(failed(format!(
                "The working copy's folder {text} has a comma, bracket, *, ? or \\ in its path, so kviqi can't limit the agent to it. Set KVIQI_DATA_DIR to a plain folder."
            )));
        }

        Ok(Self(text.into()))
    }

    pub fn as_path(&self) -> &Path {
        Path::new(&self.0)
    }

    pub fn as_str(&self) -> &str {
        &self.0
    }
}

/// The only commands a run in a read-only checkout may run, each exactly as
/// written: read-only `git` on the checkout's commits since `base`, with no
/// diff drivers or text conversions the repository's attributes could name.
pub fn read_only_commands(base: &str) -> [String; 4] {
    [
        "git status".into(),
        format!("git diff --no-ext-diff --no-textconv {base}...HEAD"),
        format!("git diff --no-ext-diff --no-textconv --stat {base}...HEAD"),
        format!("git log --oneline {base}..HEAD"),
    ]
}

/// The commands a coding run may run, besides its test commands, each
/// exactly as written. No prefix rules: `git diff --output=<file>`, `git add
/// -f` or `git commit -F <file>` could write or read files anywhere. kviqi
/// commits, pushes and opens the pull request itself.
const CODING_GIT_COMMANDS: &[&str] = &["git status", "git diff", "git diff --staged"];

/// Every command a coding run may run: [`CODING_GIT_COMMANDS`], then the
/// repository's test commands.
pub fn coding_commands(spec: &RepositorySpec) -> impl Iterator<Item = &str> {
    CODING_GIT_COMMANDS
        .iter()
        .copied()
        .chain(spec.test_commands.iter().map(String::as_str))
}

/// The commands a run in a read-only checkout may run with `commands`.
pub fn allowed_read_only_commands(base: &str, commands: Commands) -> Vec<String> {
    match commands {
        Commands::Prefix => vec!["git status".into()],
        Commands::Exact | Commands::Sandboxed => read_only_commands(base).into(),
    }
}

/// Where a coding run works, and what it may run.
pub fn coding_rules(spec: &RepositorySpec, commands: Commands) -> String {
    let may_run = match commands {
        Commands::Exact | Commands::Prefix => format!(
            "The only commands you may run are these, exactly as written: {}.",
            quoted(coding_commands(spec))
        ),
        Commands::Sandboxed => {
            let tests = if spec.test_commands.is_empty() {
                String::new()
            } else {
                format!(
                    " Its test commands are {}.",
                    quoted(spec.test_commands.iter().map(String::as_str))
                )
            };
            format!(
                "You may run commands, such as its tests, in a sandbox: you can only write inside this working copy, and there is no network.{tests}"
            )
        }
    };

    [
        format!(
            "You are working in a git working copy of {}, on branch {}. Edit its files to do the task.",
            spec.name, spec.branch
        ),
        may_run,
        "Don't commit, push or open pull requests: when you finish, kviqi commits your changes, pushes them and opens the pull request.".into(),
    ]
    .join("\n")
}

/// What a run in a read-only checkout is there for, what it may run, and
/// that it may change nothing. `has_changes` is whether kviqi gives it the
/// checkout's changes at the end of the task.
pub fn read_only_rules(
    purpose: Purpose<'_>,
    base: &str,
    commands: Commands,
    has_changes: bool,
) -> String {
    let listed = allowed_read_only_commands(base, commands);
    let listed = quoted(listed.iter().map(String::as_str));
    let may_run = match commands {
        Commands::Exact => {
            format!("The only commands you may run are these, exactly as written: {listed}.")
        }
        Commands::Prefix if has_changes => {
            format!(
                "The only command you may run is {listed}. {} are at the end of the task.",
                purpose.changes_label()
            )
        }
        Commands::Prefix => format!("The only command you may run is {listed}."),
        Commands::Sandboxed => {
            format!(
                "You may run read-only commands, such as {listed}, in a sandbox with no network."
            )
        }
    };
    let dont_change =
        "Don't edit, create or delete files, and don't run the code, its tests or its build.";

    match purpose {
        Purpose::Review(spec) => [
            format!(
                "You are reviewing pull request #{} of {} in a read-only git checkout of its head commit. Its base branch is {base}.",
                spec.number, spec.repository.name
            ),
            may_run,
            dont_change.into(),
        ],
        Purpose::Plan { spec, branch } => [
            [
                if branch == spec.branch {
                    format!(
                        "You are planning this task in a read-only git checkout of {}, on the task's branch {branch}. The default branch is {base}.",
                        spec.repository.name
                    )
                } else {
                    format!(
                        "You are planning this task in a read-only git checkout of {}, on its default branch {branch}, as the task has no branch on GitHub yet.",
                        spec.repository.name
                    )
                },
                "Read the task and the code, and answer with a plan, laid out as the task's prompt asks, and any questions.".into(),
            ]
            .join("\n"),
            may_run,
            format!("{dont_change} kviqi doesn't commit anything from this run."),
        ],
    }
    .join("\n")
}

/// Each command in backticks, separated by commas.
fn quoted<'a>(commands: impl Iterator<Item = &'a str>) -> String {
    commands
        .map(|command| format!("`{command}`"))
        .collect::<Vec<_>>()
        .join(", ")
}

// The test makes a symlink, which needs developer mode on Windows.
#[cfg(all(test, unix))]
mod tests {
    use super::*;
    use crate::temp_dir::TempDir;

    #[test]
    fn a_root_is_the_real_path_and_refuses_what_a_rule_cannot_hold() {
        let folder = TempDir::new("kviqi-root-").unwrap();
        let plain = folder.path().join("a b");
        fs::create_dir(&plain).unwrap();
        let link = folder.path().join("link");
        std::os::unix::fs::symlink(&plain, &link).unwrap();

        let root = Root::of(&link).unwrap();

        assert_eq!(root.as_path(), fs::canonicalize(&plain).unwrap());
        for name in ["a,b", "a(b)", "a*", "a?", "a[b]", "a\\b", "a\nb"] {
            let path = folder.path().join(name);
            fs::create_dir(&path).unwrap();
            assert!(Root::of(&path).is_err(), "{name:?}");
        }
        assert!(Root::of(&folder.path().join("missing")).is_err());
    }
}

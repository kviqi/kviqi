//! After `claude` finishes: commit what it left, push the branch, and open a
//! draft pull request, or reuse the open one.

use std::fs;
use std::time::Duration;

use serde_json::json;

use super::git::{Input, StepError, pinned};
use super::safe_config::Remote;
use super::{LOCAL_TIME_LIMIT, RepositorySpec, WorkingCopy, gh_dir};
use crate::cancel::CancelToken;
use crate::redact::{contains_secret, redact_with, truncate_chars};
use crate::types::Emitter;

pub(super) const GH_TIME_LIMIT: Duration = Duration::from_secs(2 * 60);
/// GitHub allows 65,536 characters in a pull request's description or a
/// review. Bodies and messages go on stdin, never as one long argument.
pub(super) const MAX_BODY_CHARS: usize = 60_000;

/// What a finished coding run left on GitHub.
#[derive(Debug, PartialEq, Eq)]
pub enum Published {
    /// The branch has no commits beyond the default branch.
    NoChanges,
    PullRequest {
        url: String,
    },
}

impl WorkingCopy<'_> {
    /// Fails, and unstages the changes, when a line they add holds one of
    /// `secrets` or anything that looks like a token or a private key. An
    /// agent whose commands can read files elsewhere on this machine could
    /// otherwise push them.
    fn refuse_secrets(&self, secrets: &[String], cancel: &CancelToken) -> Result<(), StepError> {
        let tools = &self.owner.tools;
        let git = |args: &[&str]| pinned(&self.git_dir, &self.path, args);
        let staged = tools.git_ok(
            &self.path,
            git(&[
                "diff",
                "--cached",
                "--no-ext-diff",
                "--no-textconv",
                "--unified=0",
            ]),
            "Checking the changes for secrets",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        let added: Vec<&str> = staged
            .stdout
            .lines()
            .filter(|line| line.starts_with('+') && !line.starts_with("+++"))
            .collect();
        if !contains_secret(&added.join("\n"), secrets) {
            return Ok(());
        }

        let _ = tools.git(
            &self.path,
            git(&["reset", "--quiet"]),
            LOCAL_TIME_LIMIT,
            cancel,
        );
        Err(StepError::failed(
            "The changes add what looks like a token or a private key, so kviqi did not commit or push them. They are still in the task's working copy.",
            "secret_in_changes",
        ))
    }

    /// Commits what is left, then pushes the branch and finds or opens its
    /// pull request, unless there is nothing beyond the default branch.
    /// `summary`, without `secrets`, goes in the commit's message and a new
    /// pull request's description.
    pub fn publish(
        &self,
        spec: &RepositorySpec,
        summary: &str,
        secrets: &[String],
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<Published, StepError> {
        let tools = &self.owner.tools;
        let path = &self.path;
        let git = |args: &[&str]| pinned(&self.git_dir, path, args);
        let summary = redact_with(summary.trim(), secrets);
        let summary = truncate_chars(&summary, MAX_BODY_CHARS);

        let status = tools.git_ok(
            path,
            git(&["status", "--porcelain"]),
            "Checking for changes",
            LOCAL_TIME_LIMIT,
            cancel,
        )?;
        if !status.stdout.trim().is_empty() {
            tools.git_ok(
                path,
                git(&["add", "--all"]),
                "Adding the changes",
                LOCAL_TIME_LIMIT,
                cancel,
            )?;
            self.refuse_secrets(secrets, cancel)?;
            let identity: &[&str] = if self.needs_identity {
                &["-c", "user.name=kviqi", "-c", "user.email=kviqi@localhost"]
            } else {
                &[]
            };
            let message = format!("{}\n\n{summary}", spec.task_title);
            let mut commit = identity.to_vec();
            commit.extend(["commit", "--quiet", "--no-verify", "--file=-"]);
            tools.git_ok_with(
                path,
                git(&commit),
                Input {
                    stdin: &message,
                    ..Input::default()
                },
                "Committing the changes",
                LOCAL_TIME_LIMIT,
                cancel,
            )?;
            emit.emit("git.committed", json!({ "message": spec.task_title }));
        }

        let range = format!("refs/remotes/origin/{}..HEAD", spec.default_branch);
        let ahead: u64 = tools
            .git_ok(
                path,
                git(&["rev-list", "--count", &range]),
                "Counting the commits",
                LOCAL_TIME_LIMIT,
                cancel,
            )?
            .stdout
            .trim()
            .parse()
            .unwrap_or(0);
        if ahead == 0 {
            return Ok(Published::NoChanges);
        }

        // No lock on the bare clone: this updates only the task's own
        // remote-tracking branch, and `git` locks each ref it writes.
        let target = format!("HEAD:refs/heads/{}", spec.branch);
        let remote = Remote {
            git_dir: &self.git_dir,
            clone_url: &spec.clone_url,
        };
        // The push and `gh` after it run late in the run, so a run signed in
        // as kviqi's GitHub App gets a fresh token for them.
        let network = self.owner.renewed_tools(emit)?;
        let pushed = network.git_network(
            path,
            git(&["push", "--quiet", "origin", &target]),
            &remote,
            cancel,
        )?;
        if !pushed.success() {
            // The next run makes the worktree again, from the remote branch.
            let _ = fs::remove_file(&self.ready);
            return Err(StepError::failed(
                format!(
                    "Pushing {} to {} was rejected: {}",
                    spec.branch,
                    spec.name,
                    pushed.tail()
                ),
                "git_push_failed",
            ));
        }
        emit.emit(
            "git.pushed",
            json!({ "branch": spec.branch, "commits": ahead }),
        );

        // Without a task branch on GitHub before this push, there is no pull
        // request to find. `gh` is told the repository, and runs outside it:
        // see [`gh_dir`].
        if self.had_remote_branch {
            let existing = network.gh_ok(
                gh_dir(&self.bare),
                [
                    "pr",
                    "list",
                    "--repo",
                    &spec.name,
                    "--head",
                    &spec.branch,
                    "--state",
                    "open",
                    "--json",
                    "url",
                    "--jq",
                    ".[0].url",
                ],
                "",
                "Looking for the pull request",
                GH_TIME_LIMIT,
                cancel,
            )?;
            if let Some(url) = pull_request_url(&existing.stdout) {
                emit.emit("pull_request.updated", json!({ "url": url }));
                return Ok(Published::PullRequest { url });
            }
        }

        let mut body = format!("{summary}\n\nOpened by kviqi for task {}.", spec.task_id);
        // The app's bot opens it, so the description says who asked.
        if let Some(requested_by) = &self.owner.requested_by {
            body.push_str(&format!("\nRequested by {requested_by} in kviqi."));
        }
        let created = network.gh_ok(
            gh_dir(&self.bare),
            [
                "pr".to_string(),
                "create".into(),
                "--repo".into(),
                spec.name.clone(),
                "--draft".into(),
                "--head".into(),
                spec.branch.clone(),
                "--base".into(),
                spec.default_branch.clone(),
                format!("--title={}", spec.task_title),
                "--body-file=-".into(),
            ],
            body.trim_start(),
            "Opening the pull request",
            GH_TIME_LIMIT,
            cancel,
        )?;
        let Some(url) = pull_request_url(&created.stdout) else {
            return Err(StepError::failed(
                "gh opened the pull request but did not say where.",
                "gh_failed",
            ));
        };
        emit.emit("pull_request.opened", json!({ "url": url }));

        Ok(Published::PullRequest { url })
    }
}

/// The last line of `gh`'s output that is an `https://` URL.
fn pull_request_url(stdout: &str) -> Option<String> {
    stdout
        .lines()
        .map(str::trim)
        .rfind(|line| line.starts_with("https://") && !line.contains(char::is_whitespace))
        .map(String::from)
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn finds_the_url_in_ghs_output() {
        assert_eq!(pull_request_url(""), None);
        assert_eq!(pull_request_url("null\n"), None);
        assert_eq!(
            pull_request_url("Creating draft pull request\nhttps://github.com/a/b/pull/7\n"),
            Some("https://github.com/a/b/pull/7".into())
        );
    }
}

//! A code review run's working copy: a fresh read-only checkout of the pull
//! request's head commit (see [`ReadOnlyCopy`]), where nothing runs the pull
//! request's code. After the run, kviqi posts the review with `gh`.

use std::path::Path;

use serde::Deserialize;
use serde_json::json;

use super::git::StepError;
use super::publish::{GH_TIME_LIMIT, MAX_BODY_CHARS};
use super::read_only::ReadOnlyCopy;
use super::repository::is_plain_branch;
use super::{ReviewSpec, WorkingCopies, gh_dir};
use crate::cancel::CancelToken;
use crate::redact::{redact_with, truncate_chars};
use crate::types::Emitter;

/// What `gh pr view` says about a pull request. A missing field is empty.
#[derive(Debug, Default, Deserialize)]
#[serde(default, rename_all = "camelCase")]
struct PullRequestView {
    state: String,
    base_ref_name: String,
    head_ref_oid: String,
}

impl WorkingCopies {
    /// Fetches the pull request's base branch and head, and makes a fresh
    /// detached worktree at its head commit. Fails when the pull request is
    /// closed or merged, and fast when another run is reviewing it.
    pub fn prepare_review(
        &self,
        spec: &ReviewSpec,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<ReadOnlyCopy<'_>, StepError> {
        let number = spec.number.to_string();
        let slot = self.read_only_slot(
            "reviews",
            &spec.repository,
            &number,
            "Another run is reviewing this pull request.",
        )?;

        let pull_request = self.view_pull_request(spec, &slot.repos, cancel)?;
        let base = format!("refs/remotes/origin/{}", pull_request.base_ref_name);
        let head = format!("refs/remotes/origin/pull/{number}/head");
        let refspecs = vec![
            format!("+refs/heads/{}:{base}", pull_request.base_ref_name),
            format!("+refs/pull/{number}/head:{head}"),
        ];
        let copy = slot.check_out(&spec.repository, refspecs, base, emit, cancel, |bare| {
            if self.commit_id(bare, &head, cancel)? != Some(pull_request.head_ref_oid.clone()) {
                return Err(StepError::failed(
                    format!(
                        "Pull request #{number} of {} changed while kviqi fetched it. Run the review again.",
                        spec.repository.name
                    ),
                    "pull_request_changed",
                ));
            }
            Ok(pull_request.head_ref_oid.clone())
        })?;
        emit.emit(
            "working_copy.created",
            json!({
                "pull_request": spec.number,
                "commit": copy.commit,
                "base": pull_request.base_ref_name,
            }),
        );

        Ok(copy)
    }

    /// The pull request's state, base branch and head commit, from `gh`,
    /// failing unless it is open and both are plain.
    fn view_pull_request(
        &self,
        spec: &ReviewSpec,
        dir: &Path,
        cancel: &CancelToken,
    ) -> Result<PullRequestView, StepError> {
        let number = spec.number.to_string();
        let output = self.tools.gh_ok(
            dir,
            [
                "pr",
                "view",
                &number,
                "--repo",
                &spec.repository.name,
                "--json",
                "state,baseRefName,headRefOid",
            ],
            "",
            "Looking up the pull request",
            GH_TIME_LIMIT,
            cancel,
        )?;
        let unreadable = || {
            StepError::failed(
                format!(
                    "gh gave an answer about pull request #{number} of {} that kviqi could not read.",
                    spec.repository.name
                ),
                "gh_failed",
            )
        };
        let view: PullRequestView =
            serde_json::from_str(output.stdout.trim()).map_err(|_| unreadable())?;

        let closed = match view.state.as_str() {
            "OPEN" => None,
            "MERGED" => Some("was merged"),
            "CLOSED" => Some("is closed"),
            _ => return Err(unreadable()),
        };
        if let Some(closed) = closed {
            return Err(StepError::failed(
                format!(
                    "Pull request #{number} of {} {closed}, so kviqi did not review it.",
                    spec.repository.name
                ),
                "pull_request_closed",
            ));
        }
        if !is_plain_branch(&view.base_ref_name) || !is_commit_id(&view.head_ref_oid) {
            return Err(StepError::failed(
                format!(
                    "The base branch or head commit of pull request #{number} of {} is not one kviqi can use.",
                    spec.repository.name
                ),
                "repository_invalid",
            ));
        }

        Ok(view)
    }
}

impl ReadOnlyCopy<'_> {
    /// Posts `review`, without `secrets`, on the pull request as one comment
    /// review. An empty review is not posted, and fails.
    pub fn post(
        &self,
        spec: &ReviewSpec,
        review: &str,
        secrets: &[String],
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<(), StepError> {
        let review = redact_with(review.trim(), secrets);
        let review = truncate_chars(&review, MAX_BODY_CHARS);
        if review.is_empty() {
            return Err(StepError::failed(
                "The agent finished without a review, so nothing was posted.",
                "review_empty",
            ));
        }

        let body = format!(
            "{review}\n\nReviewed by kviqi for task {}.",
            spec.repository.task_id
        );
        // The review is posted late in the run, so a run signed in as kviqi's
        // GitHub App gets a fresh token for it.
        self.owner.renewed_tools(emit)?.gh_ok(
            gh_dir(&self.bare),
            [
                "pr",
                "review",
                &spec.number.to_string(),
                "--repo",
                &spec.repository.name,
                "--comment",
                "--body-file=-",
            ],
            &body,
            "Posting the review",
            GH_TIME_LIMIT,
            cancel,
        )?;
        emit.emit("pull_request.reviewed", json!({ "url": spec.url() }));

        Ok(())
    }
}

/// A full commit id as `gh` gives it: 40 (SHA-1) or 64 (SHA-256) lowercase hex digits.
fn is_commit_id(id: &str) -> bool {
    matches!(id.len(), 40 | 64)
        && id
            .bytes()
            .all(|byte| byte.is_ascii_digit() || (b'a'..=b'f').contains(&byte))
}

//! A run signed in as kviqi's GitHub App: its login, and a fresh one from the
//! server for the network work late in the run. The token in the claim lasts
//! an hour, and setup and the tool can take longer.

use std::borrow::Cow;
use std::fmt;
use std::sync::Arc;

use kviqi_api::generated::agent_runtime::RunGitHubData;

use super::WorkingCopies;
use super::git::{StepError, Tools};
use crate::types::Emitter;

/// Where a run signed in as kviqi's GitHub App gets a fresh login. Tests use a fake.
pub trait GitHubLoginSource: Send + Sync {
    /// A fresh login for the attempt `attempt`, or why the server gave none, in plain words.
    fn fresh_login(&self, attempt: &str) -> Result<RunGitHubData, String>;
}

/// A run's login for kviqi's GitHub App, as [`WorkingCopies::for_run`] takes it.
pub struct RunLogin<'a> {
    pub login: &'a RunGitHubData,
    /// The attempt's public id, which the server renews the login for.
    pub attempt: &'a str,
    /// `None` on a runtime with no server to ask, where renewing fails.
    pub source: Option<Arc<dyn GitHubLoginSource>>,
}

/// Where a run's fresh login comes from.
#[derive(Clone)]
pub(super) struct Renewal {
    pub attempt: String,
    pub source: Option<Arc<dyn GitHubLoginSource>>,
}

impl fmt::Debug for Renewal {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("Renewal")
            .field("attempt", &self.attempt)
            .finish_non_exhaustive()
    }
}

impl WorkingCopies {
    /// The tools for the network work late in a run: the push, and `gh`
    /// after it. On a run signed in as kviqi's GitHub App, they get a fresh
    /// token from the server, which joins the run's secrets; the bot's name
    /// and email stay the claim's. Fails when the server gives none, and
    /// never falls back to the claim's token or your `gh` login. Runs without
    /// a login get these tools, and nothing is asked.
    pub(super) fn renewed_tools(&self, emit: &Emitter) -> Result<Cow<'_, Tools>, StepError> {
        let Some(renewal) = &self.renewal else {
            return Ok(Cow::Borrowed(&self.tools));
        };
        let failed = |message: &str| {
            StepError::failed(
                format!("kviqi could not renew the GitHub App's login: {message}"),
                "github_login_refresh_failed",
            )
        };

        let source = renewal
            .source
            .as_ref()
            .ok_or_else(|| failed("this runtime has no server to ask."))?;
        let login = source
            .fresh_login(&renewal.attempt)
            .map_err(|message| failed(&message))?;
        if login.token.trim().is_empty() {
            return Err(failed("the server sent no token."));
        }
        emit.add_secret(login.token.clone());

        Ok(Cow::Owned(self.tools.with_github_token(login.token)))
    }
}

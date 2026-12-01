//! Polling a code that a person approves in the browser: device sign-in for
//! the desktop app, and pairing for the runtime.

use std::fmt;

use crate::error::ApiError;

/// Shown when a code expired before it was approved, and the server sent no reason.
pub const CODE_EXPIRED: &str = "This sign-in code has expired. Start again to get a new one.";

/// The result of one poll.
#[derive(PartialEq, Eq)]
pub enum PollOutcome<T> {
    /// Not approved yet. Poll again later.
    Pending,
    /// Approved. What it gives is delivered only this once.
    Approved(T),
    /// The code expired or was already used (HTTP 422). Start again.
    Expired(String),
    /// The server asked to slow down (HTTP 429).
    SlowDown,
}

/// Never shows what an approval delivered: it holds a token.
impl<T> fmt::Debug for PollOutcome<T> {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            PollOutcome::Pending => write!(f, "Pending"),
            PollOutcome::Approved(_) => write!(f, "Approved([hidden])"),
            PollOutcome::Expired(message) => write!(f, "Expired({message:?})"),
            PollOutcome::SlowDown => write!(f, "SlowDown"),
        }
    }
}

/// A runtime's pairing was approved: its token, and its public id.
#[derive(Clone, PartialEq, Eq)]
pub struct PairedRuntime {
    pub token: String,
    pub runtime_public_id: String,
}

impl fmt::Debug for PairedRuntime {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("PairedRuntime")
            .field("token", &"[hidden]")
            .field("runtime_public_id", &self.runtime_public_id)
            .finish()
    }
}

/// Turns a poll answer into an outcome. `approved` is whether the server says
/// it was approved, and `delivered` what came with it, if anything.
pub(crate) fn poll_outcome<T>(
    answer: Result<(bool, Option<T>), ApiError>,
) -> Result<PollOutcome<T>, ApiError> {
    match answer {
        Ok((true, Some(delivered))) => Ok(PollOutcome::Approved(delivered)),
        Ok((true, None)) => Err(ApiError::Decode(
            "the code was approved, but no token was sent".into(),
        )),
        Ok((false, _)) => Ok(PollOutcome::Pending),
        Err(error @ ApiError::Validation { .. }) => Ok(PollOutcome::Expired(
            error
                .validation_message()
                .unwrap_or(CODE_EXPIRED)
                .to_string(),
        )),
        Err(ApiError::TooManyRequests) => Ok(PollOutcome::SlowDown),
        Err(error) => Err(error),
    }
}

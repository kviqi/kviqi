//! What the sign-in screen does after each poll, kept apart from the UI so it
//! can be tested without a window.

use std::time::Duration;

use chrono::{DateTime, FixedOffset, Utc};

use crate::api::{ApiError, PollOutcome, describe};

const MAX_POLL_INTERVAL: Duration = Duration::from_secs(60);

/// Network failures in a row before the screen says the server is unreachable.
const UNREACHABLE_AFTER: u32 = 3;

/// What to do after a poll.
#[derive(Debug, PartialEq, Eq)]
pub enum PollStep {
    /// Poll again after [`PollTracker::interval`]. `unreachable` says the
    /// server has not answered several times in a row.
    Wait {
        unreachable: bool,
    },
    Approved(String),
    /// The sign-in is over: expired, or failed with this message. Start again.
    Ended(String),
}

/// Tracks the poll interval, network failures and the code's expiry.
pub struct PollTracker {
    interval: Duration,
    network_failures: u32,
    expires_at: Option<DateTime<FixedOffset>>,
}

impl PollTracker {
    /// `expires_at` is the ISO 8601 time from the start response. When it
    /// cannot be read, the server's 422 still ends the sign-in.
    pub fn new(poll_after_seconds: u64, expires_at: &str) -> Self {
        Self {
            interval: Duration::from_secs(poll_after_seconds.max(1)),
            network_failures: 0,
            expires_at: DateTime::parse_from_rfc3339(expires_at).ok(),
        }
    }

    pub fn interval(&self) -> Duration {
        self.interval
    }

    pub fn is_expired(&self, now: DateTime<Utc>) -> bool {
        self.expires_at.is_some_and(|expires_at| now >= expires_at)
    }

    pub fn next(&mut self, outcome: Result<PollOutcome<String>, ApiError>) -> PollStep {
        if !matches!(outcome, Err(ApiError::Network(_))) {
            self.network_failures = 0;
        }

        match outcome {
            Ok(PollOutcome::Pending) => self.wait(),
            Ok(PollOutcome::SlowDown) => {
                self.interval = (self.interval * 2).min(MAX_POLL_INTERVAL);
                self.wait()
            }
            Err(ApiError::Network(_)) => {
                self.network_failures += 1;
                self.wait()
            }
            Ok(PollOutcome::Approved(token)) => PollStep::Approved(token),
            Ok(PollOutcome::Expired(message)) => PollStep::Ended(message),
            Err(error) => PollStep::Ended(describe(&error)),
        }
    }

    fn wait(&self) -> PollStep {
        PollStep::Wait {
            unreachable: self.network_failures >= UNREACHABLE_AFTER,
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn at(timestamp: &str) -> DateTime<Utc> {
        DateTime::parse_from_rfc3339(timestamp).unwrap().to_utc()
    }

    #[test]
    fn expires_at_the_given_time() {
        let tracker = PollTracker::new(5, "2026-11-10T14:00:00.250000+02:00");

        assert!(!tracker.is_expired(at("2026-11-10T12:00:00Z")));
        assert!(tracker.is_expired(at("2026-11-10T12:00:00.250Z")));
    }

    #[test]
    fn an_unreadable_expiry_never_expires_locally() {
        assert!(!PollTracker::new(5, "later").is_expired(at("2999-01-01T00:00:00Z")));
    }

    #[test]
    fn keeps_waiting_while_pending() {
        let mut tracker = PollTracker::new(5, "");

        assert_eq!(
            tracker.next(Ok(PollOutcome::Pending)),
            PollStep::Wait { unreachable: false }
        );
        assert_eq!(tracker.interval(), Duration::from_secs(5));
    }

    #[test]
    fn slows_down_when_asked() {
        let mut tracker = PollTracker::new(20, "");

        tracker.next(Ok(PollOutcome::SlowDown));
        assert_eq!(tracker.interval(), Duration::from_secs(40));
        tracker.next(Ok(PollOutcome::SlowDown));
        assert_eq!(tracker.interval(), MAX_POLL_INTERVAL);
    }

    #[test]
    fn says_the_server_is_unreachable_after_three_network_failures() {
        let mut tracker = PollTracker::new(5, "");
        let network = || Err(ApiError::Network("connection refused".into()));

        assert_eq!(
            tracker.next(network()),
            PollStep::Wait { unreachable: false }
        );
        assert_eq!(
            tracker.next(network()),
            PollStep::Wait { unreachable: false }
        );
        assert_eq!(
            tracker.next(network()),
            PollStep::Wait { unreachable: true }
        );
        assert_eq!(
            tracker.next(Ok(PollOutcome::Pending)),
            PollStep::Wait { unreachable: false }
        );
    }

    #[test]
    fn ends_on_approval_expiry_or_other_errors() {
        let mut tracker = PollTracker::new(5, "");

        assert_eq!(
            tracker.next(Ok(PollOutcome::Approved("1|t".into()))),
            PollStep::Approved("1|t".into())
        );
        assert_eq!(
            tracker.next(Ok(PollOutcome::Expired("Gone.".into()))),
            PollStep::Ended("Gone.".into())
        );
        assert_eq!(
            tracker.next(Err(ApiError::Status {
                status: 500,
                message: None
            })),
            PollStep::Ended("The server answered with HTTP 500.".into())
        );
    }
}

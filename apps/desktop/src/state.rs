//! Which connect attempt is the newest.

use std::sync::atomic::{AtomicU64, Ordering};

/// Counts connect attempts, so one still waiting on its server leaves the
/// window alone when someone has moved on, such as with "change server".
#[derive(Default)]
pub struct ConnectAttempts(AtomicU64);

impl ConnectAttempts {
    /// Starts a new attempt, and makes every earlier one stale.
    pub fn start(&self) -> u64 {
        self.0.fetch_add(1, Ordering::SeqCst) + 1
    }

    /// Whether `attempt` is still the newest one.
    pub fn is_current(&self, attempt: u64) -> bool {
        self.0.load(Ordering::SeqCst) == attempt
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn a_newer_attempt_replaces_an_older_one() {
        let attempts = ConnectAttempts::default();
        let first = attempts.start();
        assert!(attempts.is_current(first));

        let second = attempts.start();
        assert!(!attempts.is_current(first));
        assert!(attempts.is_current(second));
    }
}

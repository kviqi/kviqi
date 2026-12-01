//! Telling a running agent to stop.

use std::fmt;
use std::sync::{Arc, Condvar, Mutex, MutexGuard, PoisonError};
use std::time::{Duration, Instant};

type Waker = Box<dyn FnOnce() + Send>;

#[derive(Default)]
struct State {
    cancelled: bool,
    wakers: Vec<Waker>,
}

/// A flag that is set once, when an attempt must stop. Clones share the flag.
#[derive(Clone, Default)]
pub struct CancelToken {
    inner: Arc<(Mutex<State>, Condvar)>,
}

impl fmt::Debug for CancelToken {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.debug_struct("CancelToken")
            .field("cancelled", &self.is_cancelled())
            .finish()
    }
}

impl CancelToken {
    pub fn new() -> Self {
        Self::default()
    }

    fn state(&self) -> MutexGuard<'_, State> {
        self.inner.0.lock().unwrap_or_else(PoisonError::into_inner)
    }

    /// Stop. Wakes anything in [`CancelToken::sleep`], and runs every [`CancelToken::on_cancel`].
    pub fn cancel(&self) {
        let wakers = {
            let mut state = self.state();
            state.cancelled = true;
            std::mem::take(&mut state.wakers)
        };
        self.inner.1.notify_all();

        for wake in wakers {
            wake();
        }
    }

    pub fn is_cancelled(&self) -> bool {
        self.state().cancelled
    }

    /// Runs `wake` once when this is cancelled, or now if it already is.
    pub fn on_cancel(&self, wake: impl FnOnce() + Send + 'static) {
        let mut state = self.state();

        if state.cancelled {
            drop(state);
            wake();
        } else {
            state.wakers.push(Box::new(wake));
        }
    }

    /// Waits for `duration`, or less when cancelled. Returns whether it was cancelled.
    pub fn sleep(&self, duration: Duration) -> bool {
        let deadline = Instant::now() + duration;
        let mut state = self.state();

        while !state.cancelled {
            let now = Instant::now();
            if now >= deadline {
                return false;
            }
            state = self
                .inner
                .1
                .wait_timeout(state, deadline - now)
                .unwrap_or_else(PoisonError::into_inner)
                .0;
        }

        true
    }
}

#[cfg(test)]
mod tests {
    use std::sync::mpsc;
    use std::thread;

    use super::*;

    #[test]
    fn sleeps_until_the_time_is_up() {
        assert!(!CancelToken::new().sleep(Duration::from_millis(5)));
    }

    #[test]
    fn wakes_up_when_cancelled() {
        let token = CancelToken::new();
        let other = token.clone();
        let started = Instant::now();

        thread::spawn(move || {
            thread::sleep(Duration::from_millis(20));
            other.cancel();
        });

        assert!(token.sleep(Duration::from_secs(10)));
        assert!(token.is_cancelled());
        assert!(started.elapsed() < Duration::from_secs(5));
    }

    #[test]
    fn runs_wakers_once_when_cancelled_or_straight_away_after() {
        let token = CancelToken::new();
        let (sender, woken) = mpsc::channel();
        let early = sender.clone();
        token.on_cancel(move || early.send("early").unwrap());

        assert!(woken.try_recv().is_err());
        token.cancel();
        token.cancel();
        token.on_cancel(move || sender.send("late").unwrap());

        assert_eq!(woken.try_iter().collect::<Vec<_>>(), ["early", "late"]);
    }
}

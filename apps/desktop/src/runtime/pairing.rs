//! Pairing the built-in runtime: the app asks the server for a code, opens the
//! approval page in its window, and waits until you approve it.

use std::time::Duration;

use kviqi_api::{Client, PairedRuntime, PollOutcome};
use kviqi_runtime::api::describe;
use kviqi_runtime::cancel::CancelToken;

/// How much longer to wait between polls each time the server asks to slow down.
const SLOW_DOWN_STEP: Duration = Duration::from_secs(5);

/// The code to approve, and the page to approve it on.
#[derive(Clone, Debug, PartialEq, Eq)]
pub struct Approval {
    pub user_code: String,
    pub verification_url: String,
}

/// Pairs a runtime named `name`. `on_code` gets the code to approve as soon as
/// there is one. Returns `None` when `stop` is set first, and an error in
/// plain words when the server refuses or the code expires.
pub fn pair(
    client: &Client,
    name: &str,
    stop: &CancelToken,
    on_code: impl FnOnce(Approval),
) -> Result<Option<PairedRuntime>, String> {
    let started = client
        .start_pairing(name)
        .map_err(|error| describe(&error))?;

    on_code(Approval {
        user_code: started.user_code,
        verification_url: started.verification_url,
    });

    let mut wait = Duration::from_secs(u64::try_from(started.poll_after_seconds).unwrap_or(0));

    loop {
        if stop.sleep(wait) {
            return Ok(None);
        }

        match client
            .poll_pairing(&started.device_code)
            .map_err(|error| describe(&error))?
        {
            PollOutcome::Pending => {}
            PollOutcome::SlowDown => wait += SLOW_DOWN_STEP,
            PollOutcome::Expired(message) => return Err(message),
            PollOutcome::Approved(paired) => return Ok(Some(paired)),
        }
    }
}

#[cfg(test)]
mod tests {
    use std::sync::Mutex;

    use kviqi_api::test_support::fake_server;

    use super::*;

    const STARTED: &str = r#"{"device_code":"device-secret","user_code":"ABCD-1234","verification_url":"https://kviqi.example.com/settings/runtimes?code=ABCD-1234","expires_at":"2026-12-07T14:00:00Z","poll_after_seconds":0}"#;

    #[test]
    fn shows_the_code_and_returns_the_token_once_approved() {
        let (client, requests) = fake_server(vec![
            (200, STARTED),
            (200, r#"{"approved":false}"#),
            (
                200,
                r#"{"approved":true,"runtime_token":"runtime-secret","runtime_public_id":"rt00000001"}"#,
            ),
        ]);
        let shown = Mutex::new(None);

        let paired = pair(
            &client,
            "laptop (desktop app)",
            &CancelToken::new(),
            |code| {
                *shown.lock().unwrap() = Some(code);
            },
        )
        .unwrap()
        .unwrap();

        assert_eq!(paired.token, "runtime-secret");
        assert_eq!(paired.runtime_public_id, "rt00000001");
        assert_eq!(shown.into_inner().unwrap().unwrap().user_code, "ABCD-1234");

        let start = requests.recv().unwrap();
        assert_eq!(start.path, "/api/v1/agent-runtime/pair/start");
        assert_eq!(start.json()["name"], "laptop (desktop app)");
        assert_eq!(
            requests.recv().unwrap().json()["device_code"],
            "device-secret"
        );
    }

    #[test]
    fn says_why_when_the_code_expires() {
        let (client, _requests) = fake_server(vec![
            (200, STARTED),
            (
                422,
                r#"{"message":"This code has expired.","errors":{"device_code":["This code has expired."]}}"#,
            ),
        ]);

        let error = pair(&client, "laptop", &CancelToken::new(), |_| {}).unwrap_err();

        assert_eq!(error, "This code has expired.");
    }

    #[test]
    fn stops_waiting_when_cancelled() {
        let (client, _requests) = fake_server(vec![(
            200,
            &STARTED.replace(r#""poll_after_seconds":0"#, r#""poll_after_seconds":60"#),
        )]);
        let stop = CancelToken::new();
        let stopper = stop.clone();

        let paired = pair(&client, "laptop", &stop, move |_| stopper.cancel()).unwrap();

        assert!(paired.is_none());
    }
}

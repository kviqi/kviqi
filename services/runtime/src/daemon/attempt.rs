//! One claimed attempt: the thread that runs its adapter, and its events and
//! result until the server acknowledges them.

use std::any::Any;
use std::panic::{self, AssertUnwindSafe};
use std::sync::{Arc, Mutex, MutexGuard, PoisonError};

use kviqi_api::generated::agent_runtime::{
    RunManifestData, RuntimeAttemptReportData, RuntimeEventData,
};
use kviqi_api::generated::sync_protocol::{MAX_EVENTS_PER_REPORT, MAX_PAYLOAD_BYTES};
use serde_json::json;

use crate::cancel::CancelToken;
use crate::redact::{
    as_in_json, redact_payload, redact_payload_within, redact_with, truncate_chars,
};
use crate::types::{AdapterError, AdapterResult, AgentAdapter, Emitter, Secrets};

const MAX_SUMMARY_LENGTH: usize = 10_000;

/// One attempt's events and result, shared with the thread that runs it.
#[derive(Default)]
pub(super) struct AttemptState {
    next_seq: i64,
    pub(super) unacknowledged: Vec<RuntimeEventData>,
    result: Option<AdapterResult>,
    /// The adapter has returned.
    pub(super) finished: bool,
}

#[derive(Clone)]
pub(super) struct ActiveAttempt {
    pub(super) id: String,
    pub(super) cancel: CancelToken,
    pub(super) state: Arc<Mutex<AttemptState>>,
    /// The run's own secrets, such as its gateway token, and this runtime's
    /// token, removed from everything it reports and posts. The run can add
    /// one, such as a renewed GitHub App token.
    secrets: Secrets,
}

pub(super) fn lock(state: &Mutex<AttemptState>) -> MutexGuard<'_, AttemptState> {
    state.lock().unwrap_or_else(PoisonError::into_inner)
}

impl ActiveAttempt {
    pub(super) fn new(id: String, secrets: Vec<String>) -> Self {
        Self {
            id,
            secrets: Secrets::new(secrets),
            cancel: CancelToken::new(),
            state: Arc::new(Mutex::new(AttemptState {
                next_seq: 1,
                ..Default::default()
            })),
        }
    }

    pub(super) fn is_finished(&self) -> bool {
        lock(&self.state).finished
    }

    /// Numbers each event, removes secrets from it and replaces one too large to send.
    pub(super) fn emitter(&self) -> Emitter {
        let state = self.state.clone();
        let secrets = self.secrets.clone();
        let known = self.secrets.clone();

        Emitter::new(move |event_type, payload| {
            let secrets_in_json = as_in_json(&known.list());
            let payload = redact_payload_within(payload, MAX_PAYLOAD_BYTES, &secrets_in_json);
            let mut state = lock(&state);
            let seq = state.next_seq;
            state.next_seq += 1;
            state.unacknowledged.push(RuntimeEventData {
                seq,
                r#type: event_type.into(),
                payload: Some(payload),
            });
        })
        .with_secrets(secrets)
    }

    /// Reports a failed run, with `message` as its last event.
    pub(super) fn fail(&self, message: &str, error_code: &str) {
        self.emitter()
            .emit("run.failed", json!({ "message": message }));
        let mut state = lock(&self.state);
        state.result = Some(AdapterResult::failed(error_code));
        state.finished = true;
    }

    /// Runs the adapter on this thread, and keeps its result.
    pub(super) fn run(&self, adapter: &dyn AgentAdapter, manifest: &RunManifestData) {
        let emitter = self.emitter();
        let outcome = panic::catch_unwind(AssertUnwindSafe(|| {
            adapter.run(manifest, &emitter, &self.cancel)
        }));

        let failure = match outcome {
            Ok(Ok(result)) => {
                let secrets = self.secrets.list();
                lock(&self.state).result =
                    Some(clean_result(result, &secrets, &as_in_json(&secrets)));
                None
            }
            Ok(Err(AdapterError::Cancelled)) => None,
            Ok(Err(AdapterError::Failed(message))) => Some(message),
            Err(panic) => Some(panic_message(panic.as_ref())),
        };

        if let Some(message) = failure
            && !self.cancel.is_cancelled()
        {
            self.fail(&message, "adapter_error");
        }

        lock(&self.state).finished = true;
    }

    /// The next report: unacknowledged events, and the result once every event is in it.
    pub(super) fn report(&self) -> RuntimeAttemptReportData {
        let state = lock(&self.state);
        let events: Vec<RuntimeEventData> = state
            .unacknowledged
            .iter()
            .take(MAX_EVENTS_PER_REPORT)
            .cloned()
            .collect();
        let result = (events.len() == state.unacknowledged.len())
            .then(|| state.result.clone())
            .flatten();

        RuntimeAttemptReportData {
            attempt: self.id.clone(),
            events: Some(events),
            state: result.as_ref().map(|result| result.state),
            summary: result.as_ref().and_then(|result| result.summary.clone()),
            error_code: result.as_ref().and_then(|result| result.error_code.clone()),
            pull_request_url: result
                .as_ref()
                .and_then(|result| result.pull_request_url.clone()),
            usage: result.and_then(|result| result.usage),
        }
    }
}

/// Secrets are removed before shortening, so a cut cannot hide one from the
/// patterns. Scanning only a bounded start keeps a huge answer from blocking
/// every sync. The cut never splits a character.
fn clean_result(
    result: AdapterResult,
    secrets: &[String],
    secrets_in_json: &[String],
) -> AdapterResult {
    AdapterResult {
        summary: result.summary.map(|summary| {
            let redacted = redact_with(truncate_chars(&summary, MAX_SUMMARY_LENGTH * 2), secrets);
            truncate_chars(&redacted, MAX_SUMMARY_LENGTH).to_string()
        }),
        usage: result
            .usage
            .map(|usage| redact_payload(usage, secrets_in_json)),
        ..result
    }
}

fn panic_message(panic: &(dyn Any + Send)) -> String {
    let detail = panic
        .downcast_ref::<&str>()
        .map(|message| message.to_string())
        .or_else(|| panic.downcast_ref::<String>().cloned())
        .unwrap_or_else(|| "the adapter panicked".into());

    format!("Error: {detail}")
}

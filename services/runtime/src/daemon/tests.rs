//! The daemon against a fake server and an adapter the test controls.

use std::sync::mpsc::{self, Receiver, Sender};
use std::time::Duration;

use std::sync::Mutex;

use kviqi_api::generated::agent_runtime::{
    RunGatewayData, RuntimeAttemptAckData, RuntimeEventData,
};
use kviqi_api::generated::enums::AgentRunStatus;
use kviqi_api::generated::sync_protocol::{MAX_EVENTS_PER_REPORT, MAX_PAYLOAD_BYTES};
use serde_json::Value;

use super::*;
use crate::cancel::CancelToken;
use crate::types::{AdapterError, AdapterResult, Emitter};

const MAX_SUMMARY_LENGTH: usize = 10_000;

fn manifest() -> RunManifestData {
    RunManifestData {
        run: "run0000001".into(),
        attempt: "att0000001".into(),
        prompt: "Do the work".into(),
        agent: json!({ "tool": "controlled" }),
        context: None,
        gateway: Some(RunGatewayData {
            path: "/mcp/agents".into(),
            token: "gateway-token".into(),
            tools: vec![],
        }),
        skills: None,
        github: None,
    }
}

enum Finish {
    Succeed,
    Crash,
}

/// Runs until the test says how it ends. Hands its emitter and cancel token to the test.
struct ControlledAdapter {
    started: Mutex<Option<(Emitter, CancelToken)>>,
    finish: Mutex<Receiver<Finish>>,
}

/// The test's side of a [`ControlledAdapter`].
struct Control {
    adapter: Arc<ControlledAdapter>,
    finish: Sender<Finish>,
}

impl Control {
    fn new() -> Self {
        let (finish, receiver) = mpsc::channel();
        Self {
            adapter: Arc::new(ControlledAdapter {
                started: Mutex::new(None),
                finish: Mutex::new(receiver),
            }),
            finish,
        }
    }

    fn emit(&self, event_type: &str) {
        self.started().0.emit_empty(event_type);
    }

    fn emit_with(&self, event_type: &str, payload: Value) {
        self.started().0.emit(event_type, payload);
    }

    fn is_cancelled(&self) -> bool {
        self.started().1.is_cancelled()
    }

    fn started(&self) -> (Emitter, CancelToken) {
        let deadline = std::time::Instant::now() + Duration::from_secs(10);
        loop {
            if let Some(started) = self.adapter.started.lock().unwrap().clone() {
                return started;
            }
            assert!(
                std::time::Instant::now() < deadline,
                "the adapter never started"
            );
            thread::sleep(Duration::from_millis(2));
        }
    }

    fn end(&self, daemon: &Daemon, how: Finish) {
        self.finish.send(how).unwrap();
        daemon.wait_until_finished();
    }
}

impl AgentAdapter for ControlledAdapter {
    fn run(
        &self,
        _: &RunManifestData,
        emit: &Emitter,
        cancel: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        *self.started.lock().unwrap() = Some((emit.clone(), cancel.clone()));
        let finish = self.finish.lock().unwrap();

        loop {
            if cancel.is_cancelled() {
                return Err(AdapterError::Cancelled);
            }
            match finish.recv_timeout(Duration::from_millis(5)) {
                Ok(Finish::Succeed) => return Ok(AdapterResult::succeeded("Done")),
                Ok(Finish::Crash) => return Err(AdapterError::Failed("Error: boom".into())),
                Err(_) => {}
            }
        }
    }
}

/// An adapter that returns straight away.
struct Immediate<F>(F);

impl<F: Fn(&Emitter) -> AdapterResult + Send + Sync> AgentAdapter for Immediate<F> {
    fn run(
        &self,
        _: &RunManifestData,
        emit: &Emitter,
        _: &CancelToken,
    ) -> Result<AdapterResult, AdapterError> {
        Ok((self.0)(emit))
    }
}

/// Acknowledges everything it receives unless told to behave otherwise.
#[derive(Default)]
struct FakeApi {
    inner: Mutex<FakeApiState>,
}

#[derive(Default)]
struct FakeApiState {
    requests: Vec<RuntimeSyncData>,
    claims: Vec<RunManifestData>,
    fenced: bool,
    offline: bool,
    last_seq: i64,
}

impl FakeApi {
    fn with(&self, change: impl FnOnce(&mut FakeApiState)) {
        change(&mut self.inner.lock().unwrap());
    }

    fn requests(&self) -> Vec<RuntimeSyncData> {
        self.inner.lock().unwrap().requests.clone()
    }

    fn last_report(&self) -> Option<RuntimeAttemptReportData> {
        self.requests().last()?.attempts.as_ref()?.first().cloned()
    }

    fn last_events(&self) -> Vec<RuntimeEventData> {
        self.last_report()
            .and_then(|report| report.events)
            .unwrap_or_default()
    }
}

impl SyncApi for FakeApi {
    fn sync(&self, request: &RuntimeSyncData) -> Result<RuntimeSyncResultData, ApiError> {
        let mut state = self.inner.lock().unwrap();

        if state.offline {
            return Err(ApiError::Network("network down".into()));
        }

        state.requests.push(request.clone());
        let claims = std::mem::take(&mut state.claims);
        let mut attempts = Vec::new();

        for report in request.attempts.iter().flatten() {
            for event in report.events.iter().flatten() {
                state.last_seq = state.last_seq.max(event.seq);
            }
            attempts.push(RuntimeAttemptAckData {
                attempt: report.attempt.clone(),
                acknowledged_seq: state.last_seq,
                fenced: state.fenced,
            });
        }

        Ok(RuntimeSyncResultData {
            attempts,
            claims,
            poll_after_seconds: 5,
        })
    }
}

fn tool(id: &str) -> RuntimeToolData {
    RuntimeToolData {
        id: id.into(),
        version: Some("1.0".into()),
        provider: None,
    }
}

fn daemon_with(
    api: &Arc<FakeApi>,
    adapters: Vec<(&str, Arc<dyn AgentAdapter>)>,
    capacity: i64,
) -> Daemon {
    Daemon::new(
        api.clone(),
        "https://kviqi.example.com",
        adapters
            .into_iter()
            .map(|(id, adapter)| (id.to_string(), adapter))
            .collect(),
        vec![tool("controlled")],
        capacity,
    )
}

/// A daemon whose first sync claims a run for `adapter`.
fn claimed_daemon_with(adapter: Arc<dyn AgentAdapter>) -> (Arc<FakeApi>, Daemon) {
    let api = Arc::new(FakeApi::default());
    api.with(|state| state.claims = vec![manifest()]);
    let daemon = daemon_with(&api, vec![("controlled", adapter)], 1);
    (api, daemon)
}

fn claimed_daemon() -> (Arc<FakeApi>, Control, Daemon) {
    let control = Control::new();
    let (api, daemon) = claimed_daemon_with(control.adapter.clone());
    (api, control, daemon)
}

#[test]
fn sends_its_protocol_version_capacity_and_tools() {
    let api = Arc::new(FakeApi::default());

    daemon_with(&api, vec![], 3).sync_once().unwrap();

    let request = &api.requests()[0];
    assert_eq!(request.protocol, 1);
    assert_eq!(request.daemon_version, env!("CARGO_PKG_VERSION"));
    assert_eq!(request.capacity, 3);
    assert_eq!(
        request.capabilities,
        Some(json!({ "tools": [{ "id": "controlled", "version": "1.0" }] }))
    );
}

#[test]
fn starts_a_claimed_run_and_reports_its_attempt() {
    let (api, control, mut daemon) = claimed_daemon();

    assert_eq!(daemon.sync_once().unwrap(), 5);
    assert_eq!(daemon.active_attempt_count(), 1);
    control.started();

    daemon.sync_once().unwrap();
    let report = api.last_report().unwrap();
    assert_eq!(report.attempt, "att0000001");
    assert_eq!(report.state, None);
    control.end(&daemon, Finish::Succeed);
}

#[test]
fn sends_events_until_they_are_acknowledged() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.emit_with("progress.updated", json!({ "percent": 50 }));

    daemon.sync_once().unwrap();
    assert_eq!(
        api.last_events(),
        vec![RuntimeEventData {
            seq: 1,
            r#type: "progress.updated".into(),
            payload: Some(json!({ "percent": 50 })),
        }]
    );

    daemon.sync_once().unwrap();
    assert_eq!(api.last_events(), vec![]);
    control.end(&daemon, Finish::Succeed);
}

#[test]
fn resends_events_after_a_network_cut_in_order() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.emit("first");

    api.with(|state| state.offline = true);
    assert!(daemon.sync_once().is_err());
    control.emit("second");
    api.with(|state| state.offline = false);

    daemon.sync_once().unwrap();
    let seqs: Vec<i64> = api.last_events().iter().map(|event| event.seq).collect();
    assert_eq!(seqs, [1, 2]);
    control.end(&daemon, Finish::Succeed);
}

#[test]
fn reports_the_final_state_and_then_forgets_the_attempt() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.end(&daemon, Finish::Succeed);

    daemon.sync_once().unwrap();
    let report = api.last_report().unwrap();
    assert_eq!(report.state, Some(AgentRunStatus::Succeeded));
    assert_eq!(report.summary.as_deref(), Some("Done"));
    assert_eq!(daemon.active_attempt_count(), 0);
}

#[test]
fn keeps_the_final_state_when_the_network_is_down() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.end(&daemon, Finish::Succeed);

    api.with(|state| state.offline = true);
    assert!(daemon.sync_once().is_err());
    assert_eq!(daemon.active_attempt_count(), 1);

    api.with(|state| state.offline = false);
    daemon.sync_once().unwrap();
    assert_eq!(
        api.last_report().unwrap().state,
        Some(AgentRunStatus::Succeeded)
    );
    assert_eq!(daemon.active_attempt_count(), 0);
}

#[test]
fn holds_back_the_final_state_until_every_event_is_sent() {
    let (api, mut daemon) = claimed_daemon_with(Arc::new(Immediate(|emit: &Emitter| {
        for _ in 0..250 {
            emit.emit_empty("progress.updated");
        }
        AdapterResult::succeeded("Done")
    })));

    daemon.sync_once().unwrap();
    daemon.wait_until_finished();

    daemon.sync_once().unwrap();
    assert_eq!(api.last_events().len(), MAX_EVENTS_PER_REPORT);
    assert_eq!(api.last_report().unwrap().state, None);

    daemon.sync_once().unwrap();
    assert_eq!(api.last_events().len(), 50);
    assert_eq!(
        api.last_report().unwrap().state,
        Some(AgentRunStatus::Succeeded)
    );
    assert_eq!(daemon.active_attempt_count(), 0);
}

#[test]
fn stops_work_when_the_server_fences_an_attempt() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.started();
    api.with(|state| state.fenced = true);
    daemon.sync_once().unwrap();

    assert!(control.is_cancelled());
    assert_eq!(daemon.active_attempt_count(), 0);
}

#[test]
fn reports_a_failed_run_when_the_adapter_fails() {
    let (api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.end(&daemon, Finish::Crash);
    daemon.sync_once().unwrap();

    let report = api.last_report().unwrap();
    assert_eq!(report.state, Some(AgentRunStatus::Failed));
    assert_eq!(report.error_code.as_deref(), Some("adapter_error"));
    assert_eq!(report.events.unwrap()[0].r#type, "run.failed");
}

#[test]
fn reports_a_failed_run_when_the_adapter_panics() {
    let (api, mut daemon) =
        claimed_daemon_with(Arc::new(Immediate(|_: &Emitter| -> AdapterResult {
            panic!("boom")
        })));

    daemon.sync_once().unwrap();
    daemon.wait_until_finished();
    daemon.sync_once().unwrap();

    let report = api.last_report().unwrap();
    assert_eq!(report.error_code.as_deref(), Some("adapter_error"));
    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "message": "Error: boom" }))
    );
}

#[test]
fn says_fresh_start_only_on_its_first_sync() {
    let api = Arc::new(FakeApi::default());
    let mut daemon = daemon_with(&api, vec![], 1);

    daemon.sync_once().unwrap();
    daemon.sync_once().unwrap();

    let requests = api.requests();
    assert_eq!(requests[0].fresh_start, Some(true));
    assert_eq!(requests[1].fresh_start, Some(false));
}

#[test]
fn keeps_saying_fresh_start_until_a_sync_gets_through() {
    let api = Arc::new(FakeApi::default());
    let mut daemon = daemon_with(&api, vec![], 1);

    api.with(|state| state.offline = true);
    assert!(daemon.sync_once().is_err());
    api.with(|state| state.offline = false);

    daemon.sync_once().unwrap();
    assert_eq!(api.requests()[0].fresh_start, Some(true));
}

#[test]
fn fails_a_run_whose_tool_it_cannot_run() {
    let api = Arc::new(FakeApi::default());
    let mut daemon = daemon_with(&api, vec![], 1);

    api.with(|state| state.claims = vec![manifest()]);
    daemon.sync_once().unwrap();
    daemon.sync_once().unwrap();

    let report = api.last_report().unwrap();
    assert_eq!(report.state, Some(AgentRunStatus::Failed));
    assert_eq!(report.error_code.as_deref(), Some("tool_not_supported"));
    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "message": "This version of kviqi cannot run controlled yet." }))
    );
    assert_eq!(daemon.active_attempt_count(), 0);
}

/// The report for a run whose adapter returns `result` straight away.
fn report_from(
    adapter: impl Fn(&Emitter) -> AdapterResult + Send + Sync + 'static,
) -> RuntimeAttemptReportData {
    let (api, mut daemon) = claimed_daemon_with(Arc::new(Immediate(adapter)));

    daemon.sync_once().unwrap();
    daemon.wait_until_finished();
    daemon.sync_once().unwrap();

    api.last_report().unwrap()
}

#[test]
fn removes_secrets_and_shortens_long_summaries_before_reporting() {
    let secret = "sk-ant-abcdefghijklmnopqrstuvwxyz";
    let report = report_from(move |emit| {
        emit.emit(
            "run.failed",
            json!({ "message": format!("Bad key {secret}") }),
        );
        AdapterResult::succeeded(format!("Key {secret} {}", "x".repeat(20_000)))
            .with_usage(json!({ "note": secret, "num_turns": 1 }))
    });

    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "message": "Bad key [redacted]" }))
    );
    let summary = report.summary.unwrap();
    assert!(!summary.contains(secret));
    assert_eq!(summary.chars().count(), MAX_SUMMARY_LENGTH);
    assert_eq!(
        report.usage,
        Some(json!({ "note": "[redacted]", "num_turns": 1 }))
    );
}

#[test]
fn hands_the_adapter_the_runs_secrets_and_its_own_and_removes_both() {
    let runtime_token = "runtime-token-without-a-known-shape";
    let gateway_token = manifest().gateway.unwrap().token;
    let (api, daemon) = claimed_daemon_with(Arc::new(Immediate(move |emit: &Emitter| {
        emit.emit("run.note", json!({ "secrets": emit.secrets() }));
        AdapterResult::succeeded(format!("Token {runtime_token}."))
    })));
    let mut daemon = daemon.with_runtime_secrets(vec![runtime_token.into()]);

    daemon.sync_once().unwrap();
    daemon.wait_until_finished();
    daemon.sync_once().unwrap();
    let report = api.last_report().unwrap();

    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "secrets": ["[redacted]", "[redacted]"] }))
    );
    assert_eq!(report.summary.as_deref(), Some("Token [redacted]."));
    assert!(!gateway_token.is_empty());
}

#[test]
fn removes_a_secret_the_run_added_while_it_ran() {
    // Like a renewed GitHub App token: no shape the generic patterns would know.
    let renewed = "renewed-token-without-a-known-shape";
    let report = report_from(move |emit| {
        emit.add_secret(renewed.into());
        emit.emit(
            "run.note",
            json!({ "message": format!("Pushed with {renewed}") }),
        );
        AdapterResult::succeeded(format!("Token {renewed}."))
    });

    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "message": "Pushed with [redacted]" }))
    );
    assert_eq!(report.summary.as_deref(), Some("Token [redacted]."));
}

#[test]
fn removes_the_runs_gateway_token_wherever_it_is_echoed() {
    // The token has no shape the generic patterns would know.
    let token = manifest().gateway.unwrap().token;
    let echoed = token.clone();
    let report = report_from(move |emit| {
        emit.emit(
            "run.failed",
            json!({ "message": format!("Header was {echoed}"), echoed.clone(): 1 }),
        );
        AdapterResult::succeeded(format!("The token is {echoed}."))
            .with_usage(json!({ "note": echoed }))
    });

    assert_eq!(
        report.events.unwrap()[0].payload,
        Some(json!({ "message": "Header was [redacted]", "[redacted]": 1 }))
    );
    assert_eq!(report.summary.as_deref(), Some("The token is [redacted]."));
    assert_eq!(report.usage, Some(json!({ "note": "[redacted]" })));
    assert!(!token.is_empty());
}

#[test]
fn never_cuts_a_summary_in_the_middle_of_a_character() {
    let report = report_from(|_| AdapterResult::succeeded(format!("{}😀é", "x".repeat(9_999))));

    let summary = report.summary.unwrap();
    assert_eq!(summary.chars().count(), MAX_SUMMARY_LENGTH);
    assert!(summary.ends_with('😀'));
}

#[test]
fn stopping_waits_for_running_attempts_to_end() {
    let (_api, control, mut daemon) = claimed_daemon();

    daemon.sync_once().unwrap();
    control.started();
    daemon.stop_all();

    assert!(daemon.wait_until_stopped(Duration::from_secs(2)));
    assert!(control.is_cancelled());
}

#[test]
fn stopping_gives_up_on_an_attempt_that_will_not_end() {
    let (_api, mut daemon) = claimed_daemon_with(Arc::new(Immediate(|_: &Emitter| {
        thread::sleep(Duration::from_millis(500));
        AdapterResult::succeeded("Done")
    })));

    daemon.sync_once().unwrap();
    daemon.stop_all();

    assert!(!daemon.wait_until_stopped(Duration::from_millis(50)));
    daemon.wait_until_finished();
}

#[test]
fn replaces_an_event_payload_too_large_to_send() {
    let report = report_from(|emit| {
        emit.emit("big", json!({ "text": "x".repeat(MAX_PAYLOAD_BYTES) }));
        emit.emit("small", json!({ "text": "x".repeat(1000) }));
        AdapterResult::succeeded("Done")
    });

    let events = report.events.unwrap();
    assert_eq!(events[0].payload, Some(json!({ "truncated": true })));
    assert_eq!(events[1].payload, Some(json!({ "text": "x".repeat(1000) })));
}

#[test]
fn counts_running_agents_for_an_app_to_show() {
    let (_api, control, mut daemon) = claimed_daemon();
    let activity = daemon.activity();
    assert_eq!(activity.running(), 0);

    daemon.sync_once().unwrap();
    control.started();
    assert_eq!(activity.running(), 1);

    control.end(&daemon, Finish::Succeed);
    daemon.sync_once().unwrap();
    assert_eq!(activity.running(), 0);
}

#[test]
fn stopping_cancels_running_agents_at_once() {
    let (_api, control, mut daemon) = claimed_daemon();
    daemon.sync_once().unwrap();
    control.started();

    daemon.stopping.cancel();

    assert!(control.is_cancelled());
}

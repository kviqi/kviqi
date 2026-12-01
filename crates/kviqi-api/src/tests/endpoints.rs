//! The endpoints: their paths, bodies and answers.

use serde_json::json;

use crate::generated::agent_runtime::{
    RuntimeAttemptReportData, RuntimeEventData, RuntimeSyncData, RuntimeToolData,
};
use crate::generated::enums::AgentRunStatus;
use crate::test_support::fake_server;
use crate::{ApiError, PairedRuntime, PollOutcome};

#[test]
fn starts_and_polls_a_runtime_pairing() {
    let (client, requests) = fake_server(vec![
        (
            201,
            r#"{"device_code":"secret-device-code","user_code":"ABCD-EFGH","verification_url":"http://kviqi.test/agent-runtimes/pair?code=ABCD-EFGH","expires_at":"2026-11-10T12:00:00+00:00","poll_after_seconds":5}"#,
        ),
        (200, r#"{"approved":false}"#),
        (
            200,
            r#"{"approved":true,"runtime_token":"secret-runtime-token","runtime_public_id":"rtm0000001"}"#,
        ),
    ]);

    let started = client.start_pairing("workstation").expect("start");
    assert_eq!(started.user_code, "ABCD-EFGH");
    assert_eq!(started.poll_after_seconds, 5);
    assert!(!format!("{started:?}").contains("secret-device-code"));

    let request = requests.recv().expect("start request");
    assert_eq!(request.method, "POST");
    assert_eq!(request.path, "/api/v1/agent-runtime/pair/start");
    assert_eq!(request.json(), json!({"name": "workstation"}));

    assert_eq!(
        client.poll_pairing(&started.device_code),
        Ok(PollOutcome::Pending)
    );

    let request = requests.recv().expect("poll request");
    assert_eq!(request.path, "/api/v1/agent-runtime/pair/poll");
    assert_eq!(request.json(), json!({"device_code": "secret-device-code"}));

    let approved = client.poll_pairing(&started.device_code).expect("poll");
    assert_eq!(
        approved,
        PollOutcome::Approved(PairedRuntime {
            token: "secret-runtime-token".into(),
            runtime_public_id: "rtm0000001".into(),
        })
    );
    assert!(!format!("{approved:?}").contains("secret-runtime-token"));
}

#[test]
fn a_poll_says_when_to_slow_down_or_start_again() {
    let (client, _requests) = fake_server(vec![
        (429, r#"{"message":"Too Many Attempts."}"#),
        (
            422,
            r#"{"message":"This pairing has expired.","errors":{"device_code":["This pairing has expired."]}}"#,
        ),
        (422, r#"{"message":"","errors":{}}"#),
        (200, r#"{"approved":true,"runtime_token":null}"#),
        (500, r#"{"message":"Server Error"}"#),
    ]);

    assert_eq!(client.poll_pairing("code"), Ok(PollOutcome::SlowDown));
    assert_eq!(
        client.poll_pairing("code"),
        Ok(PollOutcome::Expired("This pairing has expired.".into()))
    );
    assert_eq!(
        client.poll_pairing("code"),
        Ok(PollOutcome::Expired(crate::CODE_EXPIRED.into()))
    );
    assert!(matches!(
        client.poll_pairing("code"),
        Err(ApiError::Decode(_))
    ));
    assert!(matches!(
        client.poll_pairing("code"),
        Err(ApiError::Status { status: 500, .. })
    ));
}

#[test]
fn syncs_with_the_runtime_token() {
    let (client, requests) = fake_server(vec![(
        200,
        r#"{"attempts":[{"attempt":"att0000001","acknowledged_seq":1,"fenced":false}],"claims":[{"run":"run0000002","attempt":"att0000002","prompt":"Go","agent":{"tool":"claude","kind":"general"},"context":null,"gateway":{"path":"/mcp/agents","token":"gateway-token","tools":["get_task"]}}],"poll_after_seconds":5}"#,
    )]);

    let result = client
        .with_token("runtime-token")
        .sync(&RuntimeSyncData {
            protocol: 1,
            daemon_version: "0.2.0".into(),
            capacity: 1,
            capabilities: Some(json!({
                "tools": [RuntimeToolData { id: "pretend".into(), version: None, provider: None }],
            })),
            attempts: Some(vec![RuntimeAttemptReportData {
                attempt: "att0000001".into(),
                events: Some(vec![RuntimeEventData {
                    seq: 1,
                    r#type: "run.completed".into(),
                    payload: Some(json!({})),
                }]),
                state: Some(AgentRunStatus::Succeeded),
                summary: Some("Done".into()),
                error_code: None,
                usage: None,
                pull_request_url: None,
            }]),
            fresh_start: Some(true),
        })
        .expect("sync");

    assert_eq!(result.attempts[0].acknowledged_seq, 1);
    assert_eq!(result.claims[0].attempt, "att0000002");
    assert_eq!(result.claims[0].agent["kind"], "general");
    assert_eq!(
        result.claims[0]
            .gateway
            .as_ref()
            .map(|gateway| &gateway.tools[..]),
        Some(&["get_task".to_string()][..])
    );
    assert_eq!(result.poll_after_seconds, 5);

    let request = requests.recv().expect("request");
    assert_eq!(request.path, "/api/v1/agent-runtime/sync");
    assert_eq!(
        request.header("authorization"),
        Some("Bearer runtime-token")
    );
    assert_eq!(
        request.json(),
        json!({
            "protocol": 1,
            "daemon_version": "0.2.0",
            "capacity": 1,
            "capabilities": {"tools": [{"id": "pretend", "version": null}]},
            "attempts": [{
                "attempt": "att0000001",
                "events": [{"seq": 1, "type": "run.completed", "payload": {}}],
                "state": "succeeded",
                "summary": "Done",
            }],
            "fresh_start": true,
        })
    );
}

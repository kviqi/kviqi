//! The paths and bodies of the endpoints the app calls, and the app's error
//! wording. The client itself is tested in `kviqi-api`.

use kviqi_api::test_support::fake_server;

use super::*;

#[test]
fn starts_and_polls_a_device_sign_in() {
    let (client, requests) = fake_server(vec![
        (
            201,
            r#"{"device_code":"secret-device-code","user_code":"ABCD-EFGH","verification_url":"http://kviqi.test/device?code=ABCD-EFGH","expires_at":"2026-11-10T12:00:00+00:00","poll_after_seconds":5}"#,
        ),
        (201, r#"{"approved":false,"token":null}"#),
        (201, r#"{"approved":true,"token":"1|plain-token"}"#),
    ]);

    let started = client.start_device_sign_in("workstation").expect("start");
    assert_eq!(started.user_code, "ABCD-EFGH");
    assert_eq!(started.poll_after_seconds, 5);
    assert!(!format!("{started:?}").contains("secret-device-code"));

    let request = requests.recv().expect("start request");
    assert_eq!(request.method, "POST");
    assert_eq!(request.path, "/api/v1/auth/device/start");
    assert_eq!(
        request.json(),
        serde_json::json!({"device_name": "workstation"})
    );

    let pending = client.poll_device_sign_in(&started.device_code);
    assert_eq!(pending, Ok(PollOutcome::Pending));

    let request = requests.recv().expect("poll request");
    assert_eq!(request.path, "/api/v1/auth/device/poll");
    assert_eq!(
        request.json(),
        serde_json::json!({"device_code": "secret-device-code"})
    );

    let approved = client
        .poll_device_sign_in(&started.device_code)
        .expect("poll");
    assert_eq!(approved, PollOutcome::Approved("1|plain-token".into()));
    assert!(!format!("{approved:?}").contains("plain-token"));
}

#[test]
fn posts_a_reply_under_its_comment() {
    let (client, requests) = fake_server(vec![(
        422,
        r#"{"message":"The body field is required.","errors":{"body":["The body field is required."]}}"#,
    )]);

    let error = client
        .with_token("1|plain-token")
        .create_comment("task123456", "", Some("cmt1234567"))
        .expect_err("validation error");

    assert_eq!(describe(&error), "The body field is required.");
    let request = requests.recv().expect("request");
    assert_eq!(request.method, "POST");
    assert_eq!(request.path, "/api/v1/tasks/task123456/comments");
    assert_eq!(
        request.header("authorization"),
        Some("Bearer 1|plain-token")
    );
    assert_eq!(
        request.json(),
        serde_json::json!({"body": "", "parent_public_id": "cmt1234567"})
    );
}

#[test]
fn reads_comment_threads() {
    let (client, requests) = fake_server(vec![(
        200,
        r#"[{"public_id":"root000001","body":"Hello","author":{"name":"Ada","email":"ada@example.com"},"parent_public_id":null,"edited_at":null,"created_at":"2026-11-10T09:30:00+00:00","mentions":[],"reactions":[],"replies":[{"public_id":"reply00001","body":"Hi","author":{"name":"Bo","email":"bo@example.com"},"parent_public_id":"root000001","edited_at":null,"created_at":"2026-11-10T09:31:00+00:00","mentions":[],"reactions":[],"replies":[],"replies_count":0}],"replies_count":1}]"#,
    )]);

    let comments = client
        .with_token("1|token")
        .task_comments("task/../x")
        .expect("comments");

    assert_eq!(comments.len(), 1);
    assert_eq!(comments[0].replies[0].author.name, "Bo");
    assert_eq!(
        requests.recv().expect("request").path,
        "/api/v1/tasks/task%2F..%2Fx/comments"
    );
}

#[test]
fn signs_out_with_the_bearer_token() {
    let (client, requests) = fake_server(vec![(204, "")]);

    assert_eq!(client.with_token("1|t").sign_out(), Ok(()));

    let request = requests.recv().expect("request");
    assert_eq!(request.method, "DELETE");
    assert_eq!(request.path, "/api/v1/auth/token");
    assert_eq!(request.header("authorization"), Some("Bearer 1|t"));
}

#[test]
fn describes_errors_in_the_apps_words() {
    assert_eq!(
        describe(&ApiError::Unauthorized),
        crate::messages::SESSION_ENDED
    );
    assert_eq!(
        describe(&ApiError::Decode("expected value".into())),
        "The server sent something this app does not understand: expected value"
    );
    assert_eq!(
        describe(&ApiError::TooManyRequests),
        "Too many requests. Wait a moment and try again."
    );
}

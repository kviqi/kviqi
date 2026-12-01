//! Commands against a fake server, with a temporary config folder.

use kviqi_api::test_support::fake_server;

use super::*;
use crate::api::NO_LONGER_PAIRED;
use crate::temp_dir::TempDir;

const INSTANCE: &str =
    r#"{"name":"Acme","protocol_version":1,"api_version":1,"min_desktop_version":"0.1.0"}"#;

/// Saves a config as if this machine were paired with `server`.
fn pair(dir: &Path, server: &str, token: &str) {
    config::save(
        dir,
        &RuntimeConfig {
            server: server.into(),
            token: token.into(),
            runtime_id: "rtm0000001".into(),
        },
    )
    .unwrap();
}

#[test]
fn login_pairs_and_saves_the_runtime_token_slowing_down_when_asked() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, requests) = fake_server(vec![
        (200, INSTANCE),
        (
            201,
            r#"{"device_code":"device","user_code":"ABCD-EFGH","verification_url":"http://kviqi.test/pair","expires_at":"2026-11-10T12:00:00+00:00","poll_after_seconds":0}"#,
        ),
        (200, r#"{"approved":false}"#),
        (429, r#"{"message":"Too Many Attempts."}"#),
        (
            200,
            r#"{"approved":true,"runtime_token":"runtime-token","runtime_public_id":"rtm0000001"}"#,
        ),
    ]);

    login(
        dir.path(),
        Some(&format!("{}/", client.base_url())),
        "workstation",
        None,
    )
    .unwrap();

    assert_eq!(
        config::load(dir.path()),
        Some(RuntimeConfig {
            server: client.base_url().to_string(),
            token: "runtime-token".into(),
            runtime_id: "rtm0000001".into(),
        })
    );
    let paths: Vec<String> = requests.try_iter().map(|request| request.path).collect();
    assert_eq!(
        paths,
        [
            "/api/v1/instance",
            "/api/v1/agent-runtime/pair/start",
            "/api/v1/agent-runtime/pair/poll",
            "/api/v1/agent-runtime/pair/poll",
            "/api/v1/agent-runtime/pair/poll",
        ]
    );
}

#[test]
fn login_with_an_install_token_pairs_at_once_under_this_machines_name() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, requests) = fake_server(vec![
        (200, INSTANCE),
        (
            200,
            r#"{"approved":true,"runtime_token":"runtime-token","runtime_public_id":"rtm0000001"}"#,
        ),
    ]);

    login(
        dir.path(),
        Some(client.base_url()),
        "build-server",
        Some("install-token"),
    )
    .unwrap();

    assert_eq!(
        config::load(dir.path()).map(|config| config.token),
        Some("runtime-token".into())
    );
    let requests: Vec<_> = requests.try_iter().collect();
    assert_eq!(requests[1].path, "/api/v1/agent-runtime/pair/poll");
    assert_eq!(
        serde_json::from_str::<serde_json::Value>(&requests[1].body).unwrap(),
        serde_json::json!({"device_code": "install-token", "name": "build-server"})
    );
}

#[test]
fn login_with_a_used_install_token_says_to_make_a_new_one() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, _requests) = fake_server(vec![
        (200, INSTANCE),
        (
            422,
            r#"{"message":"This pairing has expired or was already used.","errors":{"device_code":["This pairing has expired or was already used."]}}"#,
        ),
    ]);

    let error = login(dir.path(), Some(client.base_url()), "laptop", Some("used")).unwrap_err();

    assert_eq!(
        error.to_string(),
        "This install command has expired or was already used. Make a new one on the Runtimes page."
    );
    assert_eq!(config::load(dir.path()), None);
}

#[test]
fn turning_vertex_on_and_off_writes_and_removes_its_variables_only() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    std::fs::write(dir.path().join("env"), "ANTHROPIC_API_KEY=abc\n").unwrap();
    let env = || std::fs::read_to_string(dir.path().join("env")).unwrap();

    apply_vertex(
        dir.path(),
        &VertexChoice::On {
            project: "acme-ai".into(),
            region: "europe-west1".into(),
        },
    )
    .unwrap();

    assert!(env().starts_with("ANTHROPIC_API_KEY=abc\n"));
    assert!(env().contains("CLAUDE_CODE_USE_VERTEX=\"1\"\n"));
    assert!(env().contains("GOOGLE_CLOUD_PROJECT=\"acme-ai\"\n"));
    assert!(env().contains("CLOUD_ML_REGION=\"europe-west1\"\n"));

    apply_vertex(dir.path(), &VertexChoice::Off).unwrap();

    assert_eq!(env(), "ANTHROPIC_API_KEY=abc\n");
}

#[test]
fn login_refuses_a_server_on_another_protocol() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, _requests) = fake_server(vec![(
        200,
        r#"{"name":"Acme","protocol_version":2,"api_version":1,"min_desktop_version":"0.1.0"}"#,
    )]);

    let error = login(dir.path(), Some(client.base_url()), "workstation", None).unwrap_err();

    assert_eq!(
        error.to_string(),
        "This program uses protocol 1, but the server uses 2. Upgrade whichever is older."
    );
    assert_eq!(config::load(dir.path()), None);
}

#[test]
fn login_needs_a_server() {
    let dir = TempDir::new("kviqi-cli-").unwrap();

    let error = login(dir.path(), None, "workstation", None).unwrap_err();

    assert_eq!(
        error.to_string(),
        "Tell me which server to use: kviqi login --server <url>"
    );
}

#[test]
fn status_says_where_this_machine_is_paired() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    assert_eq!(status(dir.path()), "Not paired.");

    pair(dir.path(), "https://kviqi.example.com", "t");

    assert_eq!(
        status(dir.path()),
        "Paired with https://kviqi.example.com as runtime rtm0000001."
    );
}

#[test]
fn start_needs_a_paired_machine() {
    let dir = TempDir::new("kviqi-cli-").unwrap();

    assert_eq!(
        start(dir.path(), 1).unwrap_err().to_string(),
        "This machine is not paired yet. Run: kviqi login --server <url>"
    );
}

#[test]
fn doctor_checks_the_server_accepts_this_machine() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, requests) = fake_server(vec![
        (200, INSTANCE),
        (
            200,
            r#"{"attempts":[],"claims":[],"poll_after_seconds":30}"#,
        ),
    ]);
    pair(dir.path(), client.base_url(), "runtime-token");

    let (lines, all_ok) = doctor(dir.path());

    assert!(all_ok, "{lines:?}");
    assert!(
        lines.contains(&"ok   Found pretend".to_string()),
        "{lines:?}"
    );
    assert_eq!(
        lines.last().map(String::as_str),
        Some("ok   Server accepts this machine")
    );
    let sync = requests.try_iter().last().unwrap();
    assert_eq!(sync.header("authorization"), Some("Bearer runtime-token"));
    assert_eq!(sync.json()["capacity"], 0);
    assert_eq!(sync.json()["fresh_start"], false);
}

#[test]
fn doctor_fails_when_not_paired_or_no_longer_accepted() {
    let dir = TempDir::new("kviqi-cli-").unwrap();

    let (lines, all_ok) = doctor(dir.path());
    assert!(!all_ok);
    assert_eq!(lines.last().map(String::as_str), Some("FAIL Not paired"));

    let (client, _requests) = fake_server(vec![
        (200, INSTANCE),
        (401, r#"{"message":"Unauthenticated."}"#),
    ]);
    pair(dir.path(), client.base_url(), "revoked");

    let (lines, all_ok) = doctor(dir.path());
    assert!(!all_ok);
    assert_eq!(
        lines.last().map(String::as_str),
        Some(format!("FAIL {NO_LONGER_PAIRED}").as_str())
    );
}

#[test]
fn compares_servers_once_tidied() {
    assert!(same_server(
        "https://kviqi.example.com",
        "https://kviqi.example.com/"
    ));
    assert!(same_server(
        "HTTPS://kviqi.example.com",
        "https://kviqi.example.com"
    ));
    assert!(!same_server(
        "https://kviqi.example.com",
        "https://other.example.com"
    ));
}

#[test]
fn login_stops_when_the_code_expires() {
    let dir = TempDir::new("kviqi-cli-").unwrap();
    let (client, _requests) = fake_server(vec![
        (200, INSTANCE),
        (
            201,
            r#"{"device_code":"device","user_code":"ABCD-EFGH","verification_url":"http://kviqi.test/pair","expires_at":"2026-11-10T12:00:00+00:00","poll_after_seconds":0}"#,
        ),
        (
            422,
            r#"{"message":"This pairing has expired.","errors":{"device_code":["This pairing has expired."]}}"#,
        ),
    ]);

    let error = login(dir.path(), Some(client.base_url()), "workstation", None).unwrap_err();

    assert_eq!(error.to_string(), "This pairing has expired.");
    assert_eq!(config::load(dir.path()), None);
}

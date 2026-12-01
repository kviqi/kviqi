//! The client core: requests, headers and how answers map to errors.

use std::net::TcpListener;
use std::time::Duration;

use serde_json::json;

use super::instance_json;
use crate::generated::instance::InstanceData;
use crate::test_support::{fake_server, fake_server_with_headers};
use crate::{ApiError, Client};

#[test]
fn reads_the_instance() {
    let (client, requests) = fake_server(vec![(200, &instance_json("Acme", "0.1.0"))]);

    assert_eq!(
        client.instance(),
        Ok(InstanceData {
            name: "Acme".into(),
            protocol_version: 1,
            api_version: 1,
            min_desktop_version: "0.1.0".into(),
        })
    );

    let request = requests.recv().expect("request");
    assert_eq!(request.method, "GET");
    assert_eq!(request.path, "/api/v1/instance");
    assert_eq!(request.header("accept"), Some("application/json"));
    assert_eq!(request.header("authorization"), None);
}

#[test]
fn maps_a_rejected_token_to_unauthorized() {
    let (client, _requests) = fake_server(vec![(401, r#"{"message":"Unauthenticated."}"#)]);

    let error = client
        .with_token("revoked")
        .get::<serde_json::Value>("/navigation")
        .expect_err("unauthorized");

    assert_eq!(error, ApiError::Unauthorized);
}

#[test]
fn maps_other_statuses_with_the_server_message() {
    let (client, _requests) = fake_server(vec![
        (500, r#"{"message":"Server Error"}"#),
        (503, "<html>down</html>"),
    ]);

    assert_eq!(
        client.instance(),
        Err(ApiError::Status {
            status: 500,
            message: Some("Server Error".into())
        })
    );
    assert_eq!(
        client.instance(),
        Err(ApiError::Status {
            status: 503,
            message: None
        })
    );
}

#[test]
fn deletes_with_the_bearer_token() {
    let (client, requests) = fake_server(vec![(204, "")]);

    assert_eq!(client.with_token("1|t").delete("/auth/token"), Ok(()));

    let request = requests.recv().expect("request");
    assert_eq!(request.method, "DELETE");
    assert_eq!(request.path, "/api/v1/auth/token");
    assert_eq!(request.header("authorization"), Some("Bearer 1|t"));
}

#[test]
fn reports_an_unreachable_server_as_a_network_error() {
    let listener = TcpListener::bind("127.0.0.1:0").expect("bind");
    let address = listener.local_addr().expect("address");
    drop(listener);

    let error = Client::new(
        &format!("http://{address}"),
        "kviqi-test",
        Duration::from_secs(5),
    )
    .instance()
    .expect_err("unreachable");

    assert!(matches!(error, ApiError::Network(_)), "{error:?}");
}

#[test]
fn maps_too_many_requests() {
    let (client, _requests) = fake_server(vec![(429, r#"{"message":"Too Many Attempts."}"#)]);

    assert_eq!(client.instance(), Err(ApiError::TooManyRequests));
}

#[test]
fn does_not_follow_redirects() {
    let (client, requests) = fake_server_with_headers(vec![
        (
            301,
            "Location: https://kviqi.example.com/api/v1/agent-runtime/pair/start\r\n",
            "",
        ),
        (302, "", ""),
    ]);

    let error = client.start_pairing("workstation").expect_err("redirect");
    assert_eq!(
        error,
        ApiError::Redirected {
            location: Some("https://kviqi.example.com/api/v1/agent-runtime/pair/start".into())
        }
    );
    assert_eq!(
        error.to_string(),
        "The server moved to https://kviqi.example.com. Use that address instead."
    );
    assert_eq!(requests.recv().expect("request").method, "POST");

    let error = client.instance().expect_err("redirect");
    assert_eq!(error, ApiError::Redirected { location: None });
    assert_eq!(requests.recv().expect("request").path, "/api/v1/instance");
    assert!(requests.try_recv().is_err(), "a redirect was followed");
}

#[test]
fn sends_the_user_agent() {
    let (client, requests) = fake_server(vec![(200, &instance_json("Acme", "0.1.0"))]);

    client.instance().expect("instance");

    assert_eq!(
        requests.recv().expect("request").header("user-agent"),
        Some("kviqi-test")
    );
}

#[test]
fn maps_a_validation_error() {
    let (client, requests) = fake_server(vec![(
        422,
        r#"{"message":"The body field is required. (and 1 more error)","errors":{"body":["The body field is required."],"type":["The type is invalid."]}}"#,
    )]);

    let error = client
        .post::<_, serde_json::Value>("/things", &json!({"body": ""}))
        .expect_err("validation error");

    assert_eq!(
        error.validation_message(),
        Some("The body field is required.")
    );
    assert_eq!(error.to_string(), "The body field is required.");
    assert!(
        matches!(error, ApiError::Validation { ref errors, .. } if errors.contains_key("type"))
    );
    let request = requests.recv().expect("request");
    assert_eq!(request.method, "POST");
    assert_eq!(request.path, "/api/v1/things");
    assert_eq!(request.json(), json!({"body": ""}));
}

#[test]
fn describes_errors_without_naming_either_program() {
    assert_eq!(
        ApiError::Unauthorized.to_string(),
        "The server no longer accepts this token."
    );
    assert_eq!(
        ApiError::Decode("expected value".into()).to_string(),
        "The server sent something kviqi does not understand: expected value"
    );
}

#[test]
fn only_a_rejected_token_or_input_is_final() {
    assert!(!ApiError::Unauthorized.is_retryable());
    assert!(
        !ApiError::Validation {
            message: String::new(),
            errors: Default::default()
        }
        .is_retryable()
    );

    for error in [
        ApiError::Network("down".into()),
        ApiError::Status {
            status: 503,
            message: None,
        },
        ApiError::TooManyRequests,
        ApiError::Redirected { location: None },
        ApiError::Decode("bad".into()),
    ] {
        assert!(error.is_retryable(), "{error:?}");
    }
}

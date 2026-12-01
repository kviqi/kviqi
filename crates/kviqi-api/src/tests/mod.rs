//! The client against a fake HTTP server on `127.0.0.1`.

mod client;
mod endpoints;

/// An `InstanceData` payload.
fn instance_json(name: &str, min_desktop_version: &str) -> String {
    serde_json::json!({
        "name": name,
        "protocol_version": 1,
        "api_version": 1,
        "min_desktop_version": min_desktop_version,
    })
    .to_string()
}

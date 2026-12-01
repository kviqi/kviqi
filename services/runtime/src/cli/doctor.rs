//! `kviqi doctor`: checks that everything works.

use std::path::Path;

use crate::api::{api_error, ensure_same_protocol, runtime_client};
use crate::config;
use crate::daemon::sync_request;
use crate::detect::detect_tools;
use crate::types::{DAEMON_VERSION, PROTOCOL_VERSION};
use crate::vertex;

/// Checks that everything works. Returns the report lines and whether all passed.
pub fn doctor(config_dir: &Path) -> (Vec<String>, bool) {
    let mut lines = Vec::new();
    let mut all_ok = true;
    let mut report = |ok: bool, message: String| {
        lines.push(format!("{} {message}", if ok { "ok  " } else { "FAIL" }));
        all_ok &= ok;
    };

    report(
        true,
        format!("kviqi runtime {DAEMON_VERSION}, protocol {PROTOCOL_VERSION}"),
    );

    let env: Vec<_> = match config::load_environment_file(config_dir) {
        Ok(extra) => std::env::vars_os().chain(extra).collect(),
        Err(error) => {
            report(false, format!("Could not read the env file: {error}"));
            std::env::vars_os().collect()
        }
    };
    let tools = detect_tools(&env);
    for tool in &tools {
        let version = tool
            .version
            .as_deref()
            .filter(|version| !version.is_empty())
            .map(|version| format!(": {version}"))
            .unwrap_or_default();
        let provider = match tool.provider.as_deref() {
            Some(vertex::PROVIDER) => " (through Google Cloud Vertex AI)",
            _ => "",
        };
        report(true, format!("Found {}{version}{provider}", tool.id));
    }

    let Some(config) = config::load(config_dir) else {
        report(false, "Not paired".into());
        return (lines, all_ok);
    };
    report(true, format!("Paired with {}", config.server));

    let client = runtime_client(&config.server, Some(&config.token));
    let check = ensure_same_protocol(&client).and_then(|()| {
        report(
            true,
            "Server is reachable and uses the same protocol".into(),
        );
        // A sync that asks for no work and reports nothing.
        client
            .sync(&sync_request(&tools, 0, Vec::new(), false))
            .map_err(api_error)
    });

    match check {
        Ok(_) => report(true, "Server accepts this machine".into()),
        Err(error) => report(false, format!("{error:#}")),
    }

    (lines, all_ok)
}

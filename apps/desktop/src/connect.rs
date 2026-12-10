//! Connecting to a kviqi server: check its address and `GET /api/v1/instance`,
//! remember it, and load its web app in the window.

use std::time::Duration;

use kviqi_api::{ApiError, Client, normalize_server_url};
use serde::Serialize;
use tauri::{AppHandle, Manager as _, WebviewWindow};

use crate::pages::{self, AppPages, Page};
use crate::runtime::{Pair, Runtime, service};
use crate::settings::{self, Settings};
use crate::state::ConnectAttempts;
use crate::updater;
use crate::version::{APP_VERSION, app_is_too_old, check_compatibility};

const TIMEOUT: Duration = Duration::from_secs(15);

/// Why connecting failed, for the connect page.
#[derive(Debug, PartialEq, Eq, Serialize)]
pub struct ConnectError {
    pub message: String,
    /// Whether updating this app is the fix, so the page offers to.
    pub update_app: bool,
}

impl From<String> for ConnectError {
    fn from(message: String) -> Self {
        Self {
            message,
            update_app: false,
        }
    }
}

impl From<&str> for ConnectError {
    fn from(message: &str) -> Self {
        message.to_string().into()
    }
}

/// What the connect page needs when it opens.
#[derive(Debug, Serialize)]
pub struct Saved {
    /// The server the app last connected to, if any.
    pub server_url: Option<String>,
}

/// The saved server, so the connect page can connect to it straight away.
#[tauri::command]
pub async fn saved_server() -> Saved {
    let server_url = tauri::async_runtime::spawn_blocking(|| settings::load().ok())
        .await
        .ok()
        .flatten()
        .and_then(|settings| settings.server_url);

    Saved { server_url }
}

/// Checks the server at `url`, remembers it and opens its web app. The error
/// says in plain words what to fix.
///
/// It also starts running agents here when they were on, and the first time
/// shows "Agents on this computer" instead of the web app.
#[tauri::command]
pub async fn connect(
    app: AppHandle,
    window: WebviewWindow,
    url: String,
) -> Result<(), ConnectError> {
    let server_url = normalize_server_url(&url)?;
    let home = pages::kviqi_home(&server_url)?;
    let attempt = app.state::<ConnectAttempts>().start();

    let checking = app.clone();
    let page = tauri::async_runtime::spawn_blocking(move || {
        check_server(&server_url)?;

        // Someone moved on while this server was answering, such as with "change server".
        if !checking.state::<ConnectAttempts>().is_current(attempt) {
            return Ok(None);
        }

        // The settings as they were, before this connect changed them.
        let mut settings = Settings::default();
        settings::update(|saved| {
            settings = saved.clone();
            saved.server_url = Some(server_url.clone());
            saved.agents_offered = true;
        })
        .map_err(|error| format!("{error:#}"))?;

        let runtime = checking.state::<Runtime>();
        runtime.turn_off_unless_for(&server_url);
        let pairing = runtime.store().load(&server_url);
        let is_unpaired = matches!(pairing, Ok(None));

        if !settings.run_agents {
            runtime.turn_off();
        } else if !is_unpaired && !service::is_installed() {
            // Already running for this server stays running. A keychain that
            // can't be read shows its error on the agents page.
            runtime.turn_on(&server_url, Pair::Never, |_| {});
        }

        Ok::<_, ConnectError>(Some(if settings.agents_offered || !is_unpaired {
            home
        } else {
            checking
                .state::<AppPages>()
                .url(Page::Agents { first: true })
        }))
    })
    .await
    .map_err(|_| ConnectError::from("The connection check stopped unexpectedly. Try again."))??;

    match page {
        Some(page) => window
            .navigate(page)
            .map_err(|error| format!("Could not open the server: {error}").into()),
        None => Ok(()),
    }
}

/// Asks the server at `server_url` what it is, and whether this app can work with it.
pub fn check_server(server_url: &str) -> Result<(), ConnectError> {
    let client = Client::new(server_url, &format!("kviqi-desktop/{APP_VERSION}"), TIMEOUT);
    let instance = client
        .instance()
        .map_err(|error| describe(server_url, &error))?;

    check_compatibility(&instance, APP_VERSION).map_err(|message| ConnectError {
        message,
        update_app: app_is_too_old(&instance, APP_VERSION),
    })
}

/// Installs the newest version of the app and restarts into it, for when
/// the server needs a newer app.
#[tauri::command]
pub async fn update_app(app: AppHandle) -> Result<(), String> {
    updater::update_now(&app).await
}

fn describe(server_url: &str, error: &ApiError) -> String {
    match error {
        ApiError::Network(detail) => format!(
            "Could not reach {server_url}: {detail}. Check the address, and that the server is running."
        ),
        ApiError::Status { status: 404, .. } | ApiError::Decode(_) => format!(
            "{server_url} does not look like a kviqi server, or it is too old for this app. Check the address, or update the server."
        ),
        error => format!("{server_url} answered with an error: {error}"),
    }
}

#[cfg(test)]
mod tests {
    use kviqi_api::test_support::fake_server;

    use super::*;

    fn instance(api_version: i64, min_desktop_version: &str) -> String {
        serde_json::json!({
            "name": "Home kviqi",
            "protocol_version": 1,
            "api_version": api_version,
            "min_desktop_version": min_desktop_version,
        })
        .to_string()
    }

    fn check(responses: Vec<(u16, &str)>) -> Result<(), ConnectError> {
        let (client, requests) = fake_server(responses);
        let result = check_server(client.base_url());
        let request = requests.recv().unwrap();
        assert_eq!(request.path, "/api/v1/instance");
        result
    }

    #[test]
    fn accepts_a_server_this_app_can_work_with() {
        assert_eq!(check(vec![(200, &instance(1, "0.1.0"))]), Ok(()));
    }

    #[test]
    fn says_when_the_app_is_too_old() {
        let error = check(vec![(200, &instance(1, "99.0.0"))]).unwrap_err();
        assert!(
            error
                .message
                .contains("needs kviqi desktop 99.0.0 or later"),
            "{error:?}"
        );
        assert!(error.update_app);
    }

    #[test]
    fn says_when_the_server_is_too_old() {
        let error = check(vec![(200, &instance(0, "0.1.0"))]).unwrap_err();
        assert!(error.message.contains("Update the server"), "{error:?}");
        assert!(!error.update_app);
    }

    #[test]
    fn says_when_the_address_is_not_a_kviqi_server() {
        let error = check(vec![(404, "Not found")]).unwrap_err();
        assert!(
            error.message.contains("does not look like a kviqi server"),
            "{error:?}"
        );
    }

    #[test]
    fn says_when_the_server_cannot_be_reached() {
        let error = check_server("http://127.0.0.1:9").unwrap_err();
        assert!(
            error.message.contains("Could not reach http://127.0.0.1:9"),
            "{error:?}"
        );
    }
}

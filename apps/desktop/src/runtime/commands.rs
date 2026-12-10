//! What the "Agents on this computer" page (`ui/agents.html`) can ask the app.

use serde::Serialize;
use tauri::{AppHandle, Manager as _, Url};

use super::service;
use super::token::Kept;
use super::{Pair, Runtime, Status};
use crate::pages;
use crate::settings;

/// Shown when the `kviqi` service already runs agents on this computer.
const SERVICE_INSTALLED: &str = "The kviqi service already runs agents on this computer. Keep using it, or stop it with `kviqi stop` and turn this on instead.";

/// What changes only when you pair or change server.
#[derive(Debug, Serialize)]
pub struct Overview {
    /// The server the app is connected to.
    pub server: Option<String>,
    /// Whether this computer is paired with it.
    pub paired: bool,
    /// Where its token is kept.
    pub kept: Option<Kept>,
    /// Whether the `kviqi` service is set up on this computer.
    pub service_installed: bool,
    /// Why the pairing couldn't be read, such as a locked keychain.
    pub error: Option<String>,
}

#[tauri::command]
pub async fn agents_overview(app: AppHandle) -> Result<Overview, String> {
    blocking(move || {
        let server = settings::load()
            .ok()
            .and_then(|settings| settings.server_url);
        let pairing = match server.as_deref() {
            Some(server) => app.state::<Runtime>().store().load(server),
            None => Ok(None),
        };
        let (pairing, error) = match pairing {
            Ok(pairing) => (pairing, None),
            Err(error) => (None, Some(error)),
        };

        Ok(Overview {
            server,
            paired: pairing.is_some(),
            kept: pairing.map(|(_, kept)| kept),
            service_installed: service::is_installed(),
            error,
        })
    })
    .await
}

/// What the runtime is doing now. Cheap: the page asks every second or two.
#[tauri::command]
pub fn agents_status(app: AppHandle) -> Status {
    app.state::<Runtime>().status()
}

/// Turns on running agents here. Without a pairing, the window goes to the
/// page to approve this computer on.
#[tauri::command]
pub async fn agents_turn_on(app: AppHandle) -> Result<(), String> {
    blocking(move || {
        if service::is_installed() {
            return Err(SERVICE_INSTALLED.into());
        }

        let server = connected_server()?;
        settings::update(|settings| settings.run_agents = true)
            .map_err(|error| format!("{error:#}"))?;

        let approving = app.clone();
        app.state::<Runtime>()
            .turn_on(&server, Pair::IfNeeded, move |approval| {
                match Url::parse(&approval.verification_url) {
                    Ok(url) if matches!(url.scheme(), "http" | "https") => {
                        pages::navigate(&approving, url);
                    }
                    _ => eprintln!("kviqi desktop: the server sent an approval page it can't open"),
                }
            });

        Ok(())
    })
    .await
}

/// Stops running agents here, and keeps them off next time.
#[tauri::command]
pub async fn agents_turn_off(app: AppHandle) -> Result<(), String> {
    blocking(move || {
        settings::update(|settings| settings.run_agents = false)
            .map_err(|error| format!("{error:#}"))?;
        app.state::<Runtime>().turn_off();
        Ok(())
    })
    .await
}

/// Goes back to kviqi in the window.
#[tauri::command]
pub async fn open_kviqi(app: AppHandle) -> Result<(), String> {
    blocking(move || {
        pages::navigate(&app, pages::kviqi_home(&connected_server()?)?);
        Ok(())
    })
    .await
}

fn connected_server() -> Result<String, String> {
    settings::load()
        .ok()
        .and_then(|settings| settings.server_url)
        .ok_or_else(|| "Connect to a kviqi server first.".to_string())
}

/// Runs `work` off the main thread: it reads files, the keychain or the network.
async fn blocking<T: Send + 'static>(
    work: impl FnOnce() -> Result<T, String> + Send + 'static,
) -> Result<T, String> {
    tauri::async_runtime::spawn_blocking(work)
        .await
        .map_err(|_| "That stopped unexpectedly. Try again.".to_string())?
}

//! Updates from the kviqi/desktop releases on GitHub.
//!
//! An installed app looks for a newer version when it starts and every few
//! hours. It downloads it in the background, checks its signature, then asks
//! before restarting into it. The check sends nothing about you or your server.
//! Builds from source never update themselves.

use std::sync::atomic::{AtomicBool, Ordering};
use std::thread;
use std::time::Duration;

use tauri::{AppHandle, Manager as _};
use tauri_plugin_dialog::{DialogExt as _, MessageDialogButtons, MessageDialogKind};
use tauri_plugin_updater::{Update, UpdaterExt as _};

use crate::MAIN_WINDOW;

/// How often a running app looks again.
const CHECK_EVERY: Duration = Duration::from_secs(6 * 60 * 60);

/// How long looking for an update may take.
const CHECK_TIMEOUT: Duration = Duration::from_secs(30);

/// Shown when the update is already on its way.
const ALREADY_UPDATING: &str =
    "The update is already downloading. kviqi asks you to restart when it's ready.";

/// Whether an update is being downloaded or installed, so only one is.
static UPDATING: AtomicBool = AtomicBool::new(false);

/// Whether this app updates itself: only a release build packaged as a
/// `.deb` or AppImage. Any other build would replace itself with the AppImage.
pub fn updates_itself() -> bool {
    !cfg!(debug_assertions) && tauri::utils::platform::bundle_type().is_some()
}

/// Starts looking for updates in the background.
pub fn watch(app: &AppHandle) {
    if !updates_itself() {
        return;
    }

    let app = app.clone();
    let spawned = thread::Builder::new()
        .name("kviqi-updates".into())
        .spawn(move || {
            loop {
                // "Later" waits until the app starts again.
                if !look_and_offer(&app) {
                    return;
                }
                thread::sleep(CHECK_EVERY);
            }
        });

    if let Err(error) = spawned {
        eprintln!("kviqi desktop could not start checking for updates: {error}");
    }
}

/// Installs the newest version and restarts, when you asked for it, such as
/// when your server needs a newer app. The error says why not.
pub async fn update_now(app: &AppHandle) -> Result<(), String> {
    if !updates_itself() {
        return Err("This app was built from source, so it can't update itself. Pull the newest code and build it again.".into());
    }
    let _updating = Updating::start().ok_or(ALREADY_UPDATING)?;

    let update = newest(app)
        .await?
        .ok_or("There's no newer version of the app yet.")?;
    let bytes = update
        .download(|_, _| {}, || {})
        .await
        .map_err(|error| format!("Could not download the update: {error}"))?;

    let installing = app.clone();
    tauri::async_runtime::spawn_blocking(move || install(&installing, &update, &bytes))
        .await
        .map_err(|_| "The update stopped unexpectedly. Try again.".to_string())?
}

/// Marks an update as underway until dropped.
struct Updating;

impl Updating {
    /// `None` when another update is already underway.
    fn start() -> Option<Self> {
        UPDATING
            .compare_exchange(false, true, Ordering::AcqRel, Ordering::Acquire)
            .ok()
            .map(|_| Self)
    }
}

impl Drop for Updating {
    fn drop(&mut self) {
        UPDATING.store(false, Ordering::Release);
    }
}

async fn newest(app: &AppHandle) -> Result<Option<Update>, String> {
    app.updater_builder()
        .timeout(CHECK_TIMEOUT)
        .build()
        .map_err(|error| error.to_string())?
        .check()
        .await
        .map_err(|error| error.to_string())
}

/// Looks for an update and, when there is one, downloads it and asks to
/// restart into it. Returns whether to keep looking: not after "Later", nor
/// after an update that failed to install.
fn look_and_offer(app: &AppHandle) -> bool {
    // "Update the app" is already getting it.
    let Some(_updating) = Updating::start() else {
        return true;
    };

    let update = match tauri::async_runtime::block_on(newest(app)) {
        Ok(Some(update)) => update,
        Ok(None) => return true,
        Err(error) => {
            eprintln!("kviqi desktop could not check for updates: {error}");
            return true;
        }
    };
    let bytes = match tauri::async_runtime::block_on(update.download(|_, _| {}, || {})) {
        Ok(bytes) => bytes,
        Err(error) => {
            eprintln!("kviqi desktop could not download an update: {error}");
            return true;
        }
    };

    let restart = dialog(
        app,
        format!(
            "kviqi desktop {} is ready. Restart now to update? Agents running on this computer stop and start again.",
            update.version
        ),
    )
    .buttons(MessageDialogButtons::OkCancelCustom(
        "Restart now".into(),
        "Later".into(),
    ))
    .blocking_show();

    if restart && let Err(message) = install(app, &update, &bytes) {
        dialog(app, message)
            .kind(MessageDialogKind::Error)
            .blocking_show();
    }
    false
}

/// A dialog over the app's window.
fn dialog(
    app: &AppHandle,
    message: String,
) -> tauri_plugin_dialog::MessageDialogBuilder<tauri::Wry> {
    let dialog = app.dialog().message(message).title("Update kviqi");
    match app.get_webview_window(MAIN_WINDOW) {
        Some(window) => dialog.parent(&window),
        None => dialog,
    }
}

/// Installs the downloaded update and restarts into it. A `.deb` asks for
/// your password first, as any system package does.
fn install(app: &AppHandle, update: &Update, bytes: &[u8]) -> Result<(), String> {
    update
        .install(bytes)
        .map_err(|error| format!("Could not install the update: {error}"))?;
    app.restart()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn only_one_update_at_a_time() {
        let first = Updating::start().expect("nothing is updating yet");
        assert!(Updating::start().is_none());

        drop(first);
        assert!(Updating::start().is_some());
    }

    #[test]
    fn builds_from_source_never_update_themselves() {
        // Tests are never packaged by the bundler.
        assert!(!updates_itself());
    }
}

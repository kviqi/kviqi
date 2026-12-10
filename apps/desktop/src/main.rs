//! kviqi desktop: your kviqi server's web app in a desktop window, with a
//! built-in runtime that runs your agents on this computer.
//!
//! The window first shows a small connect page (`ui/`), which checks the
//! server and then loads its web app. Only the app's own pages can call the
//! commands here: Tauri refuses commands from remote pages.

#![cfg_attr(test, allow(clippy::unwrap_used, clippy::expect_used))]
// No console window behind the app on Windows.
#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

mod connect;
mod links;
mod login_path;
mod pages;
mod runtime;
mod settings;
mod state;
mod updater;
mod version;

use std::time::Duration;

use tauri::webview::NewWindowResponse;
use tauri::{App, Manager as _, RunEvent, WebviewUrl, WebviewWindowBuilder};

use links::Opens;
use pages::AppPages;
use runtime::Runtime;
use runtime::token::{SystemKeychain, TokenStore};
use state::ConnectAttempts;

const MAIN_WINDOW: &str = "main";

/// How long quitting waits for running agents to stop.
const STOP_TIMEOUT: Duration = Duration::from_secs(3);

fn main() {
    // Before anything else: it may start the app again.
    login_path::adopt_shell_path();

    let app = tauri::Builder::default()
        // First, so a second start only focuses the open window.
        .plugin(tauri_plugin_single_instance::init(|app, _args, _cwd| {
            if let Some(window) = app.get_webview_window(MAIN_WINDOW) {
                let _ = window.unminimize();
                let _ = window.show();
                let _ = window.set_focus();
            }
        }))
        .plugin(tauri_plugin_window_state::Builder::default().build())
        .plugin(tauri_plugin_dialog::init())
        .plugin(tauri_plugin_updater::Builder::new().build())
        .manage(ConnectAttempts::default())
        .invoke_handler(tauri::generate_handler![
            connect::saved_server,
            connect::connect,
            connect::update_app,
            runtime::commands::agents_overview,
            runtime::commands::agents_status,
            runtime::commands::agents_turn_on,
            runtime::commands::agents_turn_off,
            runtime::commands::open_kviqi,
        ])
        .setup(|app| {
            app.manage(built_in_runtime(app)?);
            open_main_window(app)?;
            updater::watch(app.handle());
            Ok(())
        })
        .build(tauri::generate_context!());

    match app {
        Ok(app) => app.run(|app, event| {
            if let RunEvent::Exit = event {
                app.state::<Runtime>().shut_down(STOP_TIMEOUT);
            }
        }),
        Err(error) => {
            eprintln!("kviqi desktop could not start: {error}");
            std::process::exit(1);
        }
    }
}

/// The runtime, keeping its pairing next to the settings in `~/.config/kviqi`,
/// and its clones and worktrees in the app's data folder.
fn built_in_runtime(app: &App) -> Result<Runtime, Box<dyn std::error::Error>> {
    let config_dir = settings::settings_path()
        .and_then(|path| path.parent().map(std::path::Path::to_path_buf))
        .ok_or("Could not find your config folder: HOME is not set")?;
    let data_dir = app.path().app_local_data_dir()?.join("runtime");

    Ok(Runtime::new(
        TokenStore::new(Box::new(SystemKeychain), &config_dir),
        data_dir,
        || {
            let _ = settings::update(|settings| settings.run_agents = false);
        },
    ))
}

fn open_main_window(app: &mut App) -> Result<(), Box<dyn std::error::Error>> {
    let handle = app.handle().clone();

    let window = WebviewWindowBuilder::new(app, MAIN_WINDOW, WebviewUrl::App("index.html".into()))
        .title("kviqi")
        .inner_size(1200.0, 800.0)
        .min_inner_size(800.0, 500.0)
        .center()
        .initialization_script(include_str!("shortcuts.js"))
        .on_navigation(move |url| match links::navigation(url) {
            Opens::InWindow => true,
            Opens::Outside => {
                open_outside(url.as_str());
                false
            }
            Opens::App(page) => {
                pages::open(&handle, page);
                false
            }
            Opens::Nowhere => false,
        })
        .on_new_window(|url, _features| {
            if links::new_window(&url) == Opens::Outside {
                open_outside(url.as_str());
            }
            NewWindowResponse::Deny
        })
        .build()?;

    app.manage(AppPages(window.url()?));
    Ok(())
}

fn open_outside(url: &str) {
    if let Err(error) = tauri_plugin_opener::open_url(url, None::<&str>) {
        eprintln!("kviqi desktop could not open a link: {error}");
    }
}

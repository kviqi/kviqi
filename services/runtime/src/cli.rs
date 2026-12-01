//! What each `kviqi` command does.

mod doctor;
mod run;
#[cfg(test)]
mod tests;

use std::path::Path;
use std::thread;
use std::time::Duration;

use anyhow::{Context as _, Result, anyhow, bail};
use kviqi_api::{ApiError, PairedRuntime, PollOutcome, is_insecure_remote, normalize_server_url};

pub use self::doctor::doctor;
pub use self::run::start;
use crate::api::{api_error, ensure_same_protocol, runtime_client};
use crate::config::{self, RuntimeConfig};
#[cfg(target_os = "macos")]
use crate::launch_agent::LaunchAgent;
use crate::run_at_login::RunAtLogin;
#[cfg(not(any(target_os = "macos", windows)))]
use crate::service::Service;
use crate::service::{BackgroundService, ServiceOptions, SystemRunner};
use crate::vertex;

/// How much longer to wait between polls each time the server asks to slow down.
#[cfg(not(test))]
const SLOW_DOWN_STEP: Duration = Duration::from_secs(5);
#[cfg(test)]
const SLOW_DOWN_STEP: Duration = Duration::from_millis(1);

/// The server address as typed, checked. Trailing slashes are dropped.
fn server_url(server: Option<&str>) -> Result<String> {
    let server =
        server.ok_or_else(|| anyhow!("Tell me which server to use: kviqi login --server <url>"))?;

    normalize_server_url(server).map_err(|message| anyhow!(message))
}

/// Pairs this machine with your account, and saves the runtime token. With an
/// install token from the Runtimes page it pairs straight away; without one it
/// shows a code for you to approve.
pub fn login(
    config_dir: &Path,
    server: Option<&str>,
    name: &str,
    token: Option<&str>,
) -> Result<()> {
    let server = server_url(server)?;
    let client = runtime_client(&server, None);

    ensure_same_protocol(&client)?;

    if is_insecure_remote(&server) {
        eprintln!(
            "Warning: {server} does not use https, so the runtime token will cross the network unencrypted."
        );
    }

    let paired = match token {
        Some(token) => pair_with_token(&client, token, name)?,
        None => pair_with_code(&client, name)?,
    };

    config::save(
        config_dir,
        &RuntimeConfig {
            server,
            token: paired.token,
            runtime_id: paired.runtime_public_id,
        },
    )
    .context("Could not save the config")?;

    println!("Paired as \"{name}\".");
    println!(
        "Running agents here is at your own risk, and following each tool's terms is up to you."
    );

    Ok(())
}

/// Shows a code, and waits until someone approves it in the browser.
fn pair_with_code(client: &kviqi_api::Client, name: &str) -> Result<PairedRuntime> {
    let pairing = client.start_pairing(name).map_err(api_error)?;

    println!("Open this link and approve the code {}:", pairing.user_code);
    println!("{}", pairing.verification_url);
    println!("Waiting for approval...");

    let mut wait = Duration::from_secs(u64::try_from(pairing.poll_after_seconds).unwrap_or(0));

    loop {
        thread::sleep(wait);

        match client
            .poll_pairing(&pairing.device_code)
            .map_err(api_error)?
        {
            PollOutcome::Pending => {}
            PollOutcome::SlowDown => wait += SLOW_DOWN_STEP,
            PollOutcome::Expired(message) => bail!(message),
            PollOutcome::Approved(paired) => return Ok(paired),
        }
    }
}

/// Redeems a one-time install token, which is already approved.
fn pair_with_token(client: &kviqi_api::Client, token: &str, name: &str) -> Result<PairedRuntime> {
    client.pair_with_token(token, name).map_err(|error| match error {
        ApiError::Validation { .. } => anyhow!(
            "This install command has expired or was already used. Make a new one on the Runtimes page."
        ),
        error => api_error(error),
    })
}

/// Pairs if needed, then installs and starts the background service.
pub fn setup(
    config_dir: &Path,
    server: Option<&str>,
    name: &str,
    token: Option<&str>,
    vertex: Option<&VertexChoice>,
) -> Result<()> {
    let needs_login = match (config::load(config_dir), server) {
        _ if token.is_some() => true,
        (None, _) => true,
        (Some(saved), Some(server)) => !same_server(&saved.server, server),
        (Some(_), None) => false,
    };

    if needs_login {
        login(config_dir, server, name, token)?;
    }
    if let Some(vertex) = vertex {
        apply_vertex(config_dir, vertex)?;
    }

    if !cfg!(any(target_os = "linux", target_os = "macos", windows)) {
        println!("Running in the background is not set up on this system yet. Run: kviqi start");
        return Ok(());
    }

    let program = std::env::current_exe().context("Could not find the kviqi program")?;
    let configured_dir = config::configured_dir()
        .map(std::path::absolute)
        .transpose()?;
    let service = background_service()?;

    service.install(&ServiceOptions {
        program,
        path: std::env::var("PATH").unwrap_or_default(),
        config_dir: configured_dir,
    })?;

    println!("kviqi is running, and starts by itself whenever you log in.");
    println!("See what it is doing with: {}", service.log_hint());

    Ok(())
}

/// The background service for this system: a launchd agent on macOS, the
/// Run key on Windows, a systemd user service elsewhere.
fn background_service() -> Result<Box<dyn BackgroundService>> {
    #[cfg(target_os = "macos")]
    return Ok(Box::new(LaunchAgent::for_current_user(&SystemRunner)?));

    #[cfg(windows)]
    return Ok(Box::new(RunAtLogin::for_current_user(&SystemRunner)?));

    #[cfg(not(any(target_os = "macos", windows)))]
    Ok(Box::new(Service::new(
        Service::default_unit_dir()?,
        &SystemRunner,
    )))
}

/// `kviqi start --background`, which Windows runs at login: starts kviqi
/// again with no window, then exits.
pub fn start_in_background(config_dir: Option<&Path>) -> Result<()> {
    let program = std::env::current_exe().context("Could not find the kviqi program")?;
    RunAtLogin::for_current_user(&SystemRunner)?.start_now(&program, config_dir)
}

/// Whether setup sends this machine's Claude Code and Gemini CLI to Google
/// Cloud Vertex AI, or back to their own login.
#[derive(Clone, Debug, PartialEq, Eq)]
pub enum VertexChoice {
    On { project: String, region: String },
    Off,
}

/// Writes or removes the Vertex AI variables in the `env` file, which the
/// background service reads when it starts. The project and region were
/// checked with [`vertex::parse_name`] when the arguments were read.
fn apply_vertex(config_dir: &Path, vertex: &VertexChoice) -> Result<()> {
    match vertex {
        VertexChoice::On { project, region } => {
            config::update_environment_file(config_dir, &vertex::settings(project, region), &[])
                .context("Could not save the Vertex AI settings")?;
            println!("Claude Code and Gemini CLI here now use Vertex AI in {project} ({region}).");
            println!(
                "This machine needs Google credentials: a VM's service account, or run gcloud auth application-default login."
            );
        }
        VertexChoice::Off => {
            config::update_environment_file(config_dir, &[], &vertex::variables())
                .context("Could not remove the Vertex AI settings")?;
            println!("Claude Code and Gemini CLI here use their own login again.");
        }
    }

    Ok(())
}

/// Whether two addresses name the same server once checked and tidied.
fn same_server(saved: &str, typed: &str) -> bool {
    let tidy = |url: &str| normalize_server_url(url).unwrap_or_else(|_| url.to_string());
    tidy(saved) == tidy(typed)
}

pub fn stop() -> Result<()> {
    background_service()?.stop()?;
    println!("kviqi has stopped, and will not start by itself until you run setup again.");
    Ok(())
}

pub fn status(config_dir: &Path) -> String {
    match config::load(config_dir) {
        None => "Not paired.".into(),
        Some(config) => format!(
            "Paired with {} as runtime {}.",
            config.server, config.runtime_id
        ),
    }
}

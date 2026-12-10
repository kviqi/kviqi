//! Non-secret settings in `$XDG_CONFIG_HOME/kviqi/desktop.json`.
//!
//! Never put a token here: the runtime's token has its own store (`runtime::token`).

use std::fs;
use std::path::{Path, PathBuf};
use std::sync::{Mutex, PoisonError};

use anyhow::{Context as _, Result};
use serde::{Deserialize, Serialize};

#[derive(Clone, Debug, Default, Deserialize, Serialize, PartialEq, Eq)]
pub struct Settings {
    #[serde(default)]
    pub server_url: Option<String>,
    /// Whether the built-in runtime runs agents on this computer.
    #[serde(default)]
    pub run_agents: bool,
    /// Whether the "Agents on this computer" page was shown after connecting.
    #[serde(default)]
    pub agents_offered: bool,
}

/// `$XDG_CONFIG_HOME/kviqi/desktop.json`, or `~/.config/kviqi/desktop.json`.
pub fn settings_path() -> Option<PathBuf> {
    Some(kviqi_api::config_home()?.join("kviqi").join("desktop.json"))
}

/// Reads the settings. A missing file gives the defaults.
pub fn load() -> Result<Settings> {
    match settings_path() {
        Some(path) => load_from(&path),
        None => Ok(Settings::default()),
    }
}

/// Changes the saved settings with `change`, keeping everything else.
pub fn update(change: impl FnOnce(&mut Settings)) -> Result<()> {
    let path = settings_path().context("Could not find your config folder: HOME is not set")?;
    update_at(&path, change)
}

/// One change at a time, so two never undo each other.
static UPDATES: Mutex<()> = Mutex::new(());

fn update_at(path: &Path, change: impl FnOnce(&mut Settings)) -> Result<()> {
    let _one_at_a_time = UPDATES.lock().unwrap_or_else(PoisonError::into_inner);
    let mut settings = load_from(path)?;
    change(&mut settings);
    save_to(path, &settings)
}

fn load_from(path: &Path) -> Result<Settings> {
    match fs::read_to_string(path) {
        Ok(contents) => serde_json::from_str(&contents)
            .with_context(|| format!("Could not read the settings in {}", path.display())),
        Err(error) if error.kind() == std::io::ErrorKind::NotFound => Ok(Settings::default()),
        Err(error) => {
            Err(error).with_context(|| format!("Could not open the settings in {}", path.display()))
        }
    }
}

fn save_to(path: &Path, settings: &Settings) -> Result<()> {
    if let Some(folder) = path.parent() {
        fs::create_dir_all(folder)
            .with_context(|| format!("Could not create {}", folder.display()))?;
    }

    // Written next to it, then moved over it, so it is never read half-written.
    let contents = serde_json::to_string_pretty(settings)?;
    let partial = path.with_extension("json.partial");
    fs::write(&partial, contents)
        .and_then(|()| fs::rename(&partial, path))
        .with_context(|| format!("Could not write {}", path.display()))
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn changes_one_setting_and_keeps_the_others() {
        let folder = std::env::temp_dir().join(format!(
            "kviqi-desktop-settings-test-{}",
            std::process::id()
        ));
        let path = folder.join("kviqi").join("desktop.json");

        assert_eq!(load_from(&path).unwrap(), Settings::default());

        update_at(&path, |settings| {
            settings.server_url = Some("https://kviqi.example.com".into());
        })
        .unwrap();
        update_at(&path, |settings| settings.run_agents = true).unwrap();

        let settings = load_from(&path).unwrap();
        assert_eq!(
            settings.server_url.as_deref(),
            Some("https://kviqi.example.com")
        );
        assert!(settings.run_agents);
        assert!(!settings.agents_offered);

        fs::remove_dir_all(&folder).unwrap();
    }
}

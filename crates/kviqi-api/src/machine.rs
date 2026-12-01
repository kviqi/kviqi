//! Facts about this computer that both programs need.
//!
//! The Linux and macOS answers, with Windows' own folders and computer name.

use std::path::PathBuf;

/// The longest device name sent to the server.
const MAX_DEVICE_NAME_CHARS: usize = 60;

/// This computer's name, sent when signing in or pairing. Control characters
/// are removed and it is cut to 60 characters.
pub fn device_name() -> String {
    let name = std::fs::read_to_string("/proc/sys/kernel/hostname")
        .or_else(|_| std::fs::read_to_string("/etc/hostname"))
        .ok()
        .or_else(|| std::env::var("HOSTNAME").ok())
        .or_else(|| std::env::var("COMPUTERNAME").ok())
        .unwrap_or_default();

    let name: String = name
        .trim()
        .chars()
        .filter(|character| !character.is_control())
        .take(MAX_DEVICE_NAME_CHARS)
        .collect();

    if name.is_empty() {
        "this computer".into()
    } else {
        name
    }
}

/// `$XDG_CONFIG_HOME`, or `~/.config`, or `%APPDATA%` on Windows. `None`
/// when none can be found.
pub fn config_home() -> Option<PathBuf> {
    windows_env_path("APPDATA").or_else(|| xdg_home("XDG_CONFIG_HOME", &[".config"]))
}

/// `$XDG_DATA_HOME`, or `~/.local/share`, or `%LOCALAPPDATA%` on Windows.
/// `None` when none can be found.
pub fn data_home() -> Option<PathBuf> {
    windows_env_path("LOCALAPPDATA").or_else(|| xdg_home("XDG_DATA_HOME", &[".local", "share"]))
}

/// `$HOME`, or `%USERPROFILE%` on Windows, where `HOME` is rarely set. `None`
/// when it is not set or empty.
pub fn home_dir() -> Option<PathBuf> {
    env_path("HOME").or_else(|| windows_env_path("USERPROFILE"))
}

/// [`env_path`] on Windows, and `None` elsewhere.
fn windows_env_path(variable: &str) -> Option<PathBuf> {
    if cfg!(windows) {
        env_path(variable)
    } else {
        None
    }
}

/// An environment variable as a path, ignoring an empty value.
fn env_path(variable: &str) -> Option<PathBuf> {
    std::env::var_os(variable)
        .filter(|value| !value.is_empty())
        .map(PathBuf::from)
}

/// `$<variable>`, or `in_home` in `$HOME`, ignoring empty values.
fn xdg_home(variable: &str, in_home: &[&str]) -> Option<PathBuf> {
    env_path(variable)
        .or_else(|| home_dir().map(|home| in_home.iter().fold(home, |path, part| path.join(part))))
}

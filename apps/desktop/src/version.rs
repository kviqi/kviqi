//! The compatibility check against `GET /api/v1/instance`.

use std::cmp::Ordering;

use kviqi_api::generated::instance::InstanceData;

/// The `/api/v1` version this app speaks.
pub const SUPPORTED_API_VERSION: i64 = 1;

/// This app's version.
pub const APP_VERSION: &str = env!("CARGO_PKG_VERSION");

/// Compares two `major.minor.patch` versions. Missing parts count as 0, and a
/// pre-release or build suffix (`-beta`, `+abc`) is ignored. Returns `None`
/// when either version cannot be read.
///
/// Ignoring the suffix means `1.0.0-beta` counts as `1.0.0`, not as older than
/// it as semver says. That is deliberate while there are no pre-releases; a
/// server that needs `1.0.0` would let a `1.0.0-beta` app in.
pub fn compare_versions(left: &str, right: &str) -> Option<Ordering> {
    Some(parse(left)?.cmp(&parse(right)?))
}

fn parse(version: &str) -> Option<[u64; 3]> {
    let core = version
        .trim()
        .trim_start_matches('v')
        .split(['-', '+'])
        .next()?;

    let mut parts = [0u64; 3];
    for (index, part) in core.split('.').enumerate() {
        *parts.get_mut(index)? = part.parse().ok()?;
    }

    Some(parts)
}

/// Whether this app can work with the server. The error says what to update.
pub fn check_compatibility(instance: &InstanceData, app_version: &str) -> Result<(), String> {
    if instance.api_version != SUPPORTED_API_VERSION {
        return Err(format!(
            "{} uses API version {}, but this app only speaks version {}. Update {}.",
            instance.name,
            instance.api_version,
            SUPPORTED_API_VERSION,
            if instance.api_version > SUPPORTED_API_VERSION {
                "kviqi desktop"
            } else {
                "the server"
            },
        ));
    }

    match compare_versions(app_version, &instance.min_desktop_version) {
        Some(Ordering::Less) => Err(format!(
            "{} needs kviqi desktop {} or later. This is version {}. Update the app to connect.",
            instance.name, instance.min_desktop_version, app_version,
        )),
        Some(_) => Ok(()),
        None => Err(format!(
            "{} asked for desktop version \"{}\", which this app cannot read.",
            instance.name, instance.min_desktop_version,
        )),
    }
}

/// Whether this app is the side that is too old for the server, so updating
/// it is the fix.
pub fn app_is_too_old(instance: &InstanceData, app_version: &str) -> bool {
    instance.api_version > SUPPORTED_API_VERSION
        || compare_versions(app_version, &instance.min_desktop_version) == Some(Ordering::Less)
}

#[cfg(test)]
mod tests {
    use super::*;

    fn instance(api_version: i64, min_desktop_version: &str) -> InstanceData {
        InstanceData {
            name: "kviqi".into(),
            protocol_version: 1,
            api_version,
            min_desktop_version: min_desktop_version.into(),
        }
    }

    #[test]
    fn compares_versions_numerically() {
        assert_eq!(compare_versions("0.1.0", "0.1.0"), Some(Ordering::Equal));
        assert_eq!(compare_versions("0.10.0", "0.9.9"), Some(Ordering::Greater));
        assert_eq!(compare_versions("1.2", "1.2.0"), Some(Ordering::Equal));
        assert_eq!(
            compare_versions("1.2.3-beta.1", "1.2.3"),
            Some(Ordering::Equal)
        );
        assert_eq!(compare_versions("v2.0.0", "10.0.0"), Some(Ordering::Less));
    }

    #[test]
    fn unreadable_versions_compare_as_none() {
        assert_eq!(compare_versions("one", "0.1.0"), None);
        assert_eq!(compare_versions("1.2.3.4", "0.1.0"), None);
        assert_eq!(compare_versions("", "0.1.0"), None);
    }

    #[test]
    fn accepts_a_compatible_server() {
        assert_eq!(check_compatibility(&instance(1, "0.1.0"), "0.1.0"), Ok(()));
        assert_eq!(check_compatibility(&instance(1, "0.1.0"), "0.2.0"), Ok(()));
    }

    #[test]
    fn refuses_when_the_app_is_too_old() {
        let error = check_compatibility(&instance(1, "0.3.0"), "0.2.9").unwrap_err();
        assert!(
            error.contains("needs kviqi desktop 0.3.0 or later"),
            "{error}"
        );
    }

    #[test]
    fn refuses_an_unknown_api_version() {
        let error = check_compatibility(&instance(2, "0.1.0"), "0.1.0").unwrap_err();
        assert!(error.contains("API version 2"), "{error}");
        assert!(error.contains("Update kviqi desktop"), "{error}");
    }

    #[test]
    fn knows_when_updating_the_app_is_the_fix() {
        assert!(app_is_too_old(&instance(1, "0.3.0"), "0.2.9"));
        assert!(app_is_too_old(&instance(2, "0.1.0"), "0.1.0"));
        assert!(!app_is_too_old(&instance(0, "0.1.0"), "0.1.0"));
        assert!(!app_is_too_old(&instance(1, "0.1.0"), "0.2.0"));
    }

    #[test]
    fn refuses_an_unreadable_minimum_version() {
        assert!(check_compatibility(&instance(1, "soon"), "0.1.0").is_err());
    }
}

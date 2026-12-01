//! Checks on server addresses and links.

use std::net::{Ipv4Addr, Ipv6Addr};

use ureq::http::Uri;

const SCHEME_HINT: &str = "Start the address with http:// or https://";

/// Trims and checks a server address typed by a person, and lowercases its
/// scheme. Query strings, fragments and `user:password@` are refused.
pub fn normalize_server_url(input: &str) -> Result<String, String> {
    let input = input.trim().trim_end_matches('/');

    if input.is_empty() {
        return Err("Enter the address of your kviqi server.".into());
    }
    if !input.contains("://") {
        return Err(SCHEME_HINT.into());
    }
    if input.contains('#') {
        return Err("Leave out anything after ? or # in the address.".into());
    }

    let uri: Uri = input
        .parse()
        .map_err(|_| "That does not look like a server address.".to_string())?;

    let scheme = uri.scheme_str().unwrap_or_default();
    if !is_web_scheme(scheme) {
        return Err(SCHEME_HINT.into());
    }
    if uri.query().is_some() {
        return Err("Leave out anything after ? or # in the address.".into());
    }

    let authority = uri.authority().map(|authority| authority.as_str());
    if authority.is_some_and(|authority| authority.contains('@')) {
        return Err("Leave the user name and password out of the address.".into());
    }
    let Some(authority) = authority.filter(|_| uri.host().is_some_and(|host| !host.is_empty()))
    else {
        return Err("That does not look like a server address.".into());
    };

    let path = uri.path().trim_end_matches('/');
    Ok(format!(
        "{}://{authority}{path}",
        scheme.to_ascii_lowercase()
    ))
}

/// Whether a token sent to `url` would cross the network unencrypted: plain
/// `http` to a host that is not this computer or a local development name
/// (`localhost`, `*.localhost`, `*.test`).
pub fn is_insecure_remote(url: &str) -> bool {
    let Ok(uri) = url.parse::<Uri>() else {
        return false;
    };

    uri.scheme_str()
        .is_some_and(|scheme| scheme.eq_ignore_ascii_case("http"))
        && !uri.host().is_some_and(is_local_host)
}

/// Whether `url` is a web address, the only kind this app opens in the browser.
pub fn is_web_url(url: &str) -> bool {
    url.parse::<Uri>().is_ok_and(|uri| {
        uri.scheme_str().is_some_and(is_web_scheme) && uri.host().is_some_and(|h| !h.is_empty())
    })
}

fn is_web_scheme(scheme: &str) -> bool {
    scheme.eq_ignore_ascii_case("http") || scheme.eq_ignore_ascii_case("https")
}

/// Percent-encodes one path segment, so an id can never change the path.
pub fn path_segment(value: &str) -> String {
    value
        .bytes()
        .map(|byte| match byte {
            b'A'..=b'Z' | b'a'..=b'z' | b'0'..=b'9' | b'-' | b'_' | b'.' | b'~' => {
                (byte as char).to_string()
            }
            _ => format!("%{byte:02X}"),
        })
        .collect()
}

fn is_local_host(host: &str) -> bool {
    let host = host.trim_end_matches('.').to_ascii_lowercase();
    let unbracketed = host.trim_start_matches('[').trim_end_matches(']');

    host == "localhost"
        || host.ends_with(".localhost")
        || host.ends_with(".test")
        || unbracketed
            .parse::<Ipv4Addr>()
            .is_ok_and(|ip| ip.is_loopback())
        || unbracketed
            .parse::<Ipv6Addr>()
            .is_ok_and(|ip| ip.is_loopback())
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn normalizes_server_urls() {
        assert_eq!(
            normalize_server_url("  https://kviqi.example.com/ "),
            Ok("https://kviqi.example.com".into())
        );
        assert_eq!(
            normalize_server_url("HTTP://localhost:8000"),
            Ok("http://localhost:8000".into())
        );
        assert_eq!(
            normalize_server_url("https://example.com/kviqi"),
            Ok("https://example.com/kviqi".into())
        );
    }

    #[test]
    fn refuses_addresses_that_are_not_plain_server_urls() {
        for input in [
            "",
            "kviqi.example.com",
            "ftp://kviqi.example.com",
            "https://",
            "https://kviqi.example.com/?next=x",
            "https://kviqi.example.com#top",
            "https://ada:secret@kviqi.example.com",
            "https://kviqi example.com",
        ] {
            assert!(normalize_server_url(input).is_err(), "{input}");
        }
    }

    #[test]
    fn treats_plain_http_to_another_computer_as_insecure() {
        assert!(is_insecure_remote("http://kviqi.example.com"));
        assert!(is_insecure_remote("http://192.168.1.20:8000"));
        assert!(is_insecure_remote("http://localhost.example.com"));
        assert!(is_insecure_remote("HTTP://kviqi.example.com"));
    }

    #[test]
    fn treats_https_and_local_hosts_as_safe() {
        assert!(!is_insecure_remote("https://kviqi.example.com"));
        assert!(!is_insecure_remote("http://localhost:8000"));
        assert!(!is_insecure_remote("http://LOCALHOST"));
        assert!(!is_insecure_remote("http://kviqi.localhost"));
        assert!(!is_insecure_remote("http://containers-and-tasks.test/"));
        assert!(!is_insecure_remote("http://127.0.0.1:8000"));
        assert!(!is_insecure_remote("http://127.1.2.3"));
        assert!(!is_insecure_remote("http://[::1]:8000"));
        assert!(!is_insecure_remote("not a url"));
    }

    #[test]
    fn opens_only_web_urls() {
        assert!(is_web_url("https://kviqi.example.com/device?code=ABCD"));
        assert!(is_web_url("HTTP://localhost:8000/device"));
        assert!(!is_web_url("file:///etc/passwd"));
        assert!(!is_web_url("javascript:alert(1)"));
        assert!(!is_web_url("vscode://open"));
        assert!(!is_web_url("https://"));
    }

    #[test]
    fn encodes_path_segments() {
        assert_eq!(path_segment("abc-123_x"), "abc-123_x");
        assert_eq!(path_segment("a/../b?c"), "a%2F..%2Fb%3Fc");
    }
}

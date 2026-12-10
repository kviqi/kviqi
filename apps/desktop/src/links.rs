//! Which pages open in the window, and which go to the normal browser.

use tauri::Url;

use crate::pages::Page;

#[derive(Debug, PartialEq, Eq)]
pub enum Opens {
    /// Load it in the app's window.
    InWindow,
    /// Hand it to the system: the browser, or the mail app for `mailto:`.
    Outside,
    /// One of the app's own pages, from a keyboard shortcut.
    App(Page),
    /// Do nothing.
    Nowhere,
}

/// Where the page shortcuts go (`src/shortcuts.js`).
const CHANGE_SERVER: &str = "kviqi-desktop:change-server";
const AGENTS: &str = "kviqi-desktop:agents";

/// Where a page the window navigates to opens.
///
/// Web pages stay in the window, whatever the site: kviqi's own pages, and the
/// sign-in pages of outside services, which send you back to kviqi when done.
/// Links that open a new tab, as links to other sites in kviqi do, go through
/// [`new_window`] instead.
pub fn navigation(url: &Url) -> Opens {
    match url.as_str() {
        CHANGE_SERVER => return Opens::App(Page::ChangeServer),
        AGENTS => return Opens::App(Page::Agents { first: false }),
        _ => {}
    }

    match url.scheme() {
        // The app's own connect page (`http://tauri.localhost` on Windows).
        "tauri" | "http" | "https" | "about" | "data" | "blob" => Opens::InWindow,
        "mailto" | "tel" => Opens::Outside,
        _ => Opens::Nowhere,
    }
}

/// Where a link that asks for a new tab or window opens: web pages and mail
/// links in the browser or mail app, never a second app window.
pub fn new_window(url: &Url) -> Opens {
    match url.scheme() {
        "http" | "https" | "mailto" | "tel" => Opens::Outside,
        _ => Opens::Nowhere,
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn url(value: &str) -> Url {
        Url::parse(value).unwrap()
    }

    #[test]
    fn web_pages_and_the_connect_page_open_in_the_window() {
        assert_eq!(
            navigation(&url("tauri://localhost/index.html")),
            Opens::InWindow
        );
        assert_eq!(
            navigation(&url("https://kviqi.example.com/tasks")),
            Opens::InWindow
        );
        assert_eq!(
            navigation(&url("https://github.com/login/oauth")),
            Opens::InWindow
        );
    }

    #[test]
    fn mail_links_go_to_the_mail_app() {
        assert_eq!(
            navigation(&url("mailto:someone@example.com")),
            Opens::Outside
        );
    }

    #[test]
    fn the_shortcuts_go_to_the_app_pages() {
        assert_eq!(
            navigation(&url(CHANGE_SERVER)),
            Opens::App(Page::ChangeServer)
        );
        assert_eq!(
            navigation(&url(AGENTS)),
            Opens::App(Page::Agents { first: false })
        );
        assert_eq!(
            navigation(&url("kviqi-desktop:something-else")),
            Opens::Nowhere
        );
    }

    #[test]
    fn other_schemes_open_nowhere() {
        assert_eq!(navigation(&url("file:///etc/passwd")), Opens::Nowhere);
        assert_eq!(navigation(&url("ssh://example.com")), Opens::Nowhere);
    }

    #[test]
    fn new_tabs_open_in_the_browser() {
        assert_eq!(new_window(&url("https://github.com/kviqi")), Opens::Outside);
        assert_eq!(
            new_window(&url("mailto:someone@example.com")),
            Opens::Outside
        );
        assert_eq!(new_window(&url("javascript:alert(1)")), Opens::Nowhere);
        assert_eq!(new_window(&url("file:///etc/passwd")), Opens::Nowhere);
    }
}

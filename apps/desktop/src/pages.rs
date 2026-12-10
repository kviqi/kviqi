//! The app's own pages in `ui/`: the connect page and "Agents on this computer".

use tauri::{AppHandle, Manager as _, Url};

use crate::MAIN_WINDOW;
use crate::state::ConnectAttempts;

#[derive(Clone, Copy, Debug, PartialEq, Eq)]
pub enum Page {
    /// The connect page with its form, to pick another server.
    ChangeServer,
    /// "Agents on this computer". `first` when shown by itself after connecting.
    Agents { first: bool },
}

/// Where the app's pages are: the connect page's address, `tauri://localhost/index.html`
/// on Linux and macOS.
pub struct AppPages(pub Url);

impl AppPages {
    pub fn url(&self, page: Page) -> Url {
        let (file, query) = match page {
            Page::ChangeServer => ("index.html", Some("change")),
            Page::Agents { first } => ("agents.html", first.then_some("first")),
        };

        let mut url = self.0.join(file).unwrap_or_else(|_| self.0.clone());
        url.set_query(query);
        url
    }
}

/// Shows `page` in the window.
pub fn open(app: &AppHandle, page: Page) {
    // A connect still waiting on its server must not take the window back,
    // or change what runs, once you've moved on.
    app.state::<ConnectAttempts>().start();

    navigate(app, app.state::<AppPages>().url(page));
}

/// Loads `url` in the window. Safe to call from a navigation handler, or any thread.
pub fn navigate(app: &AppHandle, url: Url) {
    let window_app = app.clone();
    let result = app.run_on_main_thread(move || {
        if let Some(window) = window_app.get_webview_window(MAIN_WINDOW)
            && let Err(error) = window.navigate(url)
        {
            eprintln!("kviqi desktop could not open a page: {error}");
        }
    });

    if let Err(error) = result {
        eprintln!("kviqi desktop could not open a page: {error}");
    }
}

/// The page to open on `server` after connecting: the dashboard, or the
/// sign-in page when signed out, rather than its public front page.
pub fn kviqi_home(server: &str) -> Result<Url, String> {
    Url::parse(&format!("{server}/dashboard"))
        .map_err(|_| "That does not look like a server address.".to_string())
}

#[cfg(test)]
mod tests {
    use super::*;

    fn pages() -> AppPages {
        AppPages(Url::parse("tauri://localhost/index.html").unwrap())
    }

    #[test]
    fn finds_the_app_pages() {
        assert_eq!(
            pages().url(Page::ChangeServer).as_str(),
            "tauri://localhost/index.html?change"
        );
        assert_eq!(
            pages().url(Page::Agents { first: true }).as_str(),
            "tauri://localhost/agents.html?first"
        );
        assert_eq!(
            pages().url(Page::Agents { first: false }).as_str(),
            "tauri://localhost/agents.html"
        );
    }

    #[test]
    fn opens_the_dashboard_on_the_server() {
        assert_eq!(
            kviqi_home("https://example.com/kviqi").unwrap().as_str(),
            "https://example.com/kviqi/dashboard"
        );
    }
}

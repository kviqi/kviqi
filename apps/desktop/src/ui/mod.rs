//! The screens. Each one is a GPUI entity; [`app::KviqiApp`] switches between them.

pub mod app;
mod connect;
mod items;
mod main_window;
mod sign_in;
mod task_detail;

use std::rc::Rc;

use chrono::{DateTime, Local};
use gpui_kit::component::alert::Alert;
use gpui_kit::component::button::Button;
use gpui_kit::component::spinner::Spinner;
use gpui_kit::component::{ActiveTheme as _, Sizable as _, h_flex, v_flex};
use gpui_kit::*;

use crate::api::{ApiError, Client, describe, is_insecure_remote};
use crate::session::Connection;

/// What a screen asks the app to do next.
pub enum AppEvent {
    /// Signed in. `client` carries the token.
    SignedIn {
        client: Client,
        server_name: String,
        notice: Option<String>,
    },
    /// Not signed in. `client` has no token.
    SignedOut {
        client: Client,
        server_name: String,
        notice: Option<String>,
    },
    /// Revoke the token and sign out.
    SignOut,
    /// Pick another server, starting from this address.
    ChangeServer(Option<String>),
}

/// A compatible server: signed in when a token was saved for it.
impl From<Connection> for AppEvent {
    fn from(connection: Connection) -> Self {
        let server_name = connection.instance.name;
        match connection.token {
            Some(token) => AppEvent::SignedIn {
                client: connection.client.with_token(&token),
                server_name,
                notice: connection.notice,
            },
            None => AppEvent::SignedOut {
                client: connection.client,
                server_name,
                notice: connection.notice,
            },
        }
    }
}

/// Set by [`app::KviqiApp`]: what to do when the server stops accepting the token.
struct SessionWatch(Rc<dyn Fn(&mut App)>);

impl Global for SessionWatch {}

/// Registers what happens when any request comes back 401.
fn watch_session(on_expired: impl Fn(&mut App) + 'static, cx: &mut App) {
    cx.set_global(SessionWatch(Rc::new(on_expired)));
}

/// Tells the app root when `error` means the session is over. The root
/// forgets the token and shows sign-in; screens only show the error.
fn report_api_error(error: &ApiError, cx: &mut App) {
    if *error == ApiError::Unauthorized
        && let Some(SessionWatch(on_expired)) = cx.try_global::<SessionWatch>()
    {
        let on_expired = on_expired.clone();
        cx.defer(move |cx| on_expired(cx));
    }
}

/// Data that is fetched from the server.
pub enum Loadable<T> {
    Loading,
    Loaded(T),
    Failed(SharedString),
}

impl<T> Loadable<T> {
    /// The loaded value, or the error in words. A 401 also ends the session.
    fn from_result(result: Result<T, ApiError>, cx: &mut App) -> Self {
        match result {
            Ok(value) => Loadable::Loaded(value),
            Err(error) => {
                report_api_error(&error, cx);
                Loadable::Failed(describe(&error).into())
            }
        }
    }
}

/// A spinner with a short label.
fn loading(label: &'static str, cx: &App) -> Div {
    h_flex()
        .gap_2()
        .p_4()
        .text_sm()
        .text_color(cx.theme().muted_foreground)
        .child(Spinner::new().small())
        .child(label)
}

/// A short, muted line for an empty list.
fn empty(text: impl Into<SharedString>, cx: &App) -> Div {
    v_flex()
        .p_4()
        .text_sm()
        .text_color(cx.theme().muted_foreground)
        .child(text.into())
}

/// An error, with a button that tries again.
fn failed_with_retry(
    id: &'static str,
    message: &SharedString,
    on_retry: impl Fn(&ClickEvent, &mut Window, &mut App) + 'static,
) -> Div {
    v_flex()
        .gap_2()
        .child(Alert::error(
            SharedString::from(format!("{id}-error")),
            message.clone(),
        ))
        .child(
            Button::new(id)
                .small()
                .label("Try again")
                .on_click(on_retry),
        )
}

/// A warning when `url` would send the token across the network unencrypted.
fn insecure_warning(url: &str) -> Option<Alert> {
    is_insecure_remote(url).then(|| {
        Alert::warning(
            "insecure-server",
            "This address uses plain http, so your sign-in token would cross the network \
             unencrypted. Use https:// unless this is a network you fully trust.",
        )
    })
}

/// The bordered, centred box the connect and sign-in screens are built in.
fn card(title: impl Into<SharedString>, subtitle: impl Into<SharedString>, cx: &App) -> Div {
    v_flex()
        .w(px(420.))
        .gap_4()
        .p_6()
        .border_1()
        .border_color(cx.theme().border)
        .rounded(cx.theme().radius)
        .child(
            v_flex()
                .gap_1()
                .child(
                    div()
                        .text_xl()
                        .font_weight(FontWeight::SEMIBOLD)
                        .child(title.into()),
                )
                .child(
                    div()
                        .text_sm()
                        .text_color(cx.theme().muted_foreground)
                        .child(subtitle.into()),
                ),
        )
}

/// Centres `content` in the window.
fn centered(content: impl IntoElement) -> Div {
    v_flex()
        .size_full()
        .items_center()
        .justify_center()
        .child(content)
}

/// An ISO 8601 time from the server in local time, as `2026-11-10 09:30`.
fn format_timestamp(timestamp: &str) -> String {
    DateTime::parse_from_rfc3339(timestamp).map_or_else(
        |_| timestamp.to_string(),
        |time| {
            time.with_timezone(&Local)
                .format("%Y-%m-%d %H:%M")
                .to_string()
        },
    )
}

#[cfg(test)]
mod tests {
    // Not `super::*`: GPUI's glob import brings its own `test` macro.
    use chrono::{DateTime, Local};

    use super::format_timestamp;

    #[test]
    fn formats_timestamps_in_local_time() {
        let local = DateTime::parse_from_rfc3339("2026-11-10T09:30:00+00:00")
            .unwrap()
            .with_timezone(&Local)
            .format("%Y-%m-%d %H:%M")
            .to_string();

        assert_eq!(format_timestamp("2026-11-10T09:30:00+00:00"), local);
        assert_eq!(format_timestamp("soon"), "soon");
    }
}

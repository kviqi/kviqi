use gpui_kit::component::{ActiveTheme as _, Theme};
use gpui_kit::*;

use super::connect::ConnectScreen;
use super::main_window::MainScreen;
use super::sign_in::SignInScreen;
use super::{AppEvent, loading, watch_session};
use crate::api::Client;
use crate::auth::keychain::Keychain;
use crate::session;

/// The window's content: one screen at a time.
pub struct KviqiApp {
    /// `None` while starting up.
    screen: Option<AnyView>,
    /// The signed-in server, while the main window shows.
    signed_in: Option<(Client, String)>,
    _appearance: Subscription,
    _screen_events: Option<Subscription>,
    /// Starting up, or ending a session.
    _task: Option<Task<()>>,
}

impl KviqiApp {
    pub fn new(window: &mut Window, cx: &mut Context<Self>) -> Self {
        Theme::sync_system_appearance(Some(window), cx);
        let appearance = cx.observe_window_appearance(window, |_, window, cx| {
            Theme::sync_system_appearance(Some(window), cx);
        });

        let window_handle = window.window_handle();
        let app = cx.weak_entity();
        watch_session(
            move |cx| {
                window_handle
                    .update(cx, |_, window, cx| {
                        app.update(cx, |this, cx| this.end_session(false, window, cx))
                            .ok();
                    })
                    .ok();
            },
            cx,
        );

        let startup = cx.spawn_in(window, async move |this, cx| {
            let outcome = cx
                .background_spawn(async move {
                    match session::saved_server_url() {
                        Ok(Some(url)) => session::connect(&url, &Keychain)
                            .map_err(|error| (Some(url), Some(error))),
                        Ok(None) => Err((None, None)),
                        Err(error) => Err((None, Some(error))),
                    }
                })
                .await;

            this.update_in(cx, |this, window, cx| match outcome {
                Ok(connection) => this.handle_event(&connection.into(), window, cx),
                Err((url, error)) => this.show_connect(url, error, window, cx),
            })
            .ok();
        });

        Self {
            screen: None,
            signed_in: None,
            _appearance: appearance,
            _screen_events: None,
            _task: Some(startup),
        }
    }

    fn show_screen<V: Render + EventEmitter<AppEvent>>(
        &mut self,
        screen: Entity<V>,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        self._screen_events = Some(cx.subscribe_in(
            &screen,
            window,
            |this, _, event, window, cx| this.handle_event(event, window, cx),
        ));
        self.screen = Some(screen.into());
        self.signed_in = None;
        cx.notify();
    }

    fn show_connect(
        &mut self,
        url: Option<String>,
        error: Option<String>,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        let screen = cx.new(|cx| ConnectScreen::new(url, error, window, cx));
        self.show_screen(screen, window, cx);
    }

    fn show_sign_in(
        &mut self,
        client: Client,
        server_name: String,
        notice: Option<String>,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        let screen = cx.new(|_| SignInScreen::new(client, server_name, notice));
        self.show_screen(screen, window, cx);
    }

    fn show_main(
        &mut self,
        client: Client,
        server_name: String,
        notice: Option<String>,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        let screen = cx.new(|cx| MainScreen::new(client.clone(), server_name.clone(), notice, cx));
        self.show_screen(screen, window, cx);
        self.signed_in = Some((client, server_name));
    }

    fn handle_event(&mut self, event: &AppEvent, window: &mut Window, cx: &mut Context<Self>) {
        match event {
            AppEvent::SignedIn {
                client,
                server_name,
                notice,
            } => self.show_main(
                client.clone(),
                server_name.clone(),
                notice.clone(),
                window,
                cx,
            ),
            AppEvent::SignedOut {
                client,
                server_name,
                notice,
            } => self.show_sign_in(
                client.clone(),
                server_name.clone(),
                notice.clone(),
                window,
                cx,
            ),
            AppEvent::SignOut => self.end_session(true, window, cx),
            AppEvent::ChangeServer(url) => self.show_connect(url.clone(), None, window, cx),
        }
    }

    /// Signs out (`sign_out`), or forgets a token the server no longer
    /// accepts, then shows sign-in. Only the first call per session does anything.
    fn end_session(&mut self, sign_out: bool, window: &mut Window, cx: &mut Context<Self>) {
        let Some((client, server_name)) = self.signed_in.take() else {
            return;
        };

        self._task = Some(cx.spawn_in(window, async move |this, cx| {
            let notice = {
                let client = client.clone();
                cx.background_spawn(async move {
                    if sign_out {
                        session::sign_out(&client, &Keychain)
                    } else {
                        Some(session::end_expired_session(&client, &Keychain))
                    }
                })
                .await
            };

            this.update_in(cx, |this, window, cx| {
                this.show_sign_in(client.without_token(), server_name, notice, window, cx)
            })
            .ok();
        }));
    }
}

impl Render for KviqiApp {
    fn render(&mut self, _: &mut Window, cx: &mut Context<Self>) -> impl IntoElement {
        let content = match &self.screen {
            Some(screen) => screen.clone().into_any_element(),
            None => loading("Starting…", cx).into_any_element(),
        };

        div()
            .size_full()
            .bg(cx.theme().background)
            .text_color(cx.theme().foreground)
            .font_family(cx.theme().font_family.clone())
            .child(content)
    }
}

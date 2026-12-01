use gpui_kit::component::Disableable as _;
use gpui_kit::component::alert::Alert;
use gpui_kit::component::button::{Button, ButtonVariants as _};
use gpui_kit::component::input::{Input, InputEvent, InputState};
use gpui_kit::*;

use super::{AppEvent, card, centered, insecure_warning};
use crate::api::normalize_server_url;
use crate::auth::keychain::Keychain;
use crate::session;

/// Asks for the server address and checks that the server is compatible.
pub struct ConnectScreen {
    url_input: Entity<InputState>,
    error: Option<SharedString>,
    connecting: bool,
    _subscription: Subscription,
    _connect: Option<Task<()>>,
}

impl EventEmitter<AppEvent> for ConnectScreen {}

impl ConnectScreen {
    pub fn new(
        url: Option<String>,
        error: Option<String>,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) -> Self {
        let url_input = cx.new(|cx| {
            InputState::new(window, cx)
                .placeholder("http://localhost:8000")
                .default_value(url.unwrap_or_default())
        });
        let subscription =
            cx.subscribe_in(
                &url_input,
                window,
                |this, _, event, window, cx| match event {
                    InputEvent::PressEnter { .. } => this.connect(window, cx),
                    // Re-render, so the plain-http warning follows the address.
                    InputEvent::Change => cx.notify(),
                    _ => {}
                },
            );

        Self {
            url_input,
            error: error.map(Into::into),
            connecting: false,
            _subscription: subscription,
            _connect: None,
        }
    }

    fn connect(&mut self, window: &mut Window, cx: &mut Context<Self>) {
        if self.connecting {
            return;
        }

        let url = self.url_input.read(cx).value().to_string();
        self.connecting = true;
        self.error = None;
        cx.notify();

        self._connect = Some(cx.spawn_in(window, async move |this, cx| {
            let result = cx
                .background_spawn(async move { session::connect(&url, &Keychain) })
                .await;

            this.update(cx, |this, cx| {
                this.connecting = false;
                match result {
                    Ok(connection) => cx.emit(AppEvent::from(connection)),
                    Err(error) => this.error = Some(error.into()),
                }
                cx.notify();
            })
            .ok();
        }));
    }
}

impl Render for ConnectScreen {
    fn render(&mut self, _: &mut Window, cx: &mut Context<Self>) -> impl IntoElement {
        let warning = normalize_server_url(&self.url_input.read(cx).value())
            .ok()
            .and_then(|url| insecure_warning(&url));

        centered(
            card(
                "Connect to kviqi",
                "Enter the address of your kviqi server.",
                cx,
            )
            .child(Input::new(&self.url_input).disabled(self.connecting))
            .children(warning)
            .children(
                self.error
                    .clone()
                    .map(|error| Alert::error("connect-error", error)),
            )
            .child(
                Button::new("connect")
                    .primary()
                    .label("Connect")
                    .loading(self.connecting)
                    .disabled(self.connecting)
                    .on_click(cx.listener(|this, _, window, cx| this.connect(window, cx))),
            ),
        )
    }
}

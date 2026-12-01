mod poll;

use chrono::Utc;
use gpui_kit::component::alert::Alert;
use gpui_kit::component::button::{Button, ButtonVariants as _};
use gpui_kit::component::link::Link;
use gpui_kit::component::{ActiveTheme as _, Disableable as _, h_flex, v_flex};
use gpui_kit::*;

use self::poll::{PollStep, PollTracker};
use super::{AppEvent, card, centered, insecure_warning, loading};
use crate::api::{Client, DeviceSignInStartedData, describe, is_web_url};
use crate::auth::keychain::Keychain;
use crate::messages::SIGN_IN_EXPIRED;
use crate::session;

enum SignInState {
    Ready,
    Starting,
    Waiting {
        user_code: SharedString,
        verification_url: SharedString,
        unreachable: bool,
    },
    Finishing,
    /// Expired or failed, with the reason. Start again.
    Ended(SharedString),
}

/// Signs in through the browser: shows a code, and polls until it is approved.
pub struct SignInScreen {
    client: Client,
    server_name: String,
    notice: Option<SharedString>,
    state: SignInState,
    _task: Option<Task<()>>,
}

impl EventEmitter<AppEvent> for SignInScreen {}

impl SignInScreen {
    pub fn new(client: Client, server_name: String, notice: Option<String>) -> Self {
        Self {
            client,
            server_name,
            notice: notice.map(Into::into),
            state: SignInState::Ready,
            _task: None,
        }
    }

    fn set_state(&mut self, state: SignInState, cx: &mut Context<Self>) {
        self.state = state;
        cx.notify();
    }

    fn start(&mut self, cx: &mut Context<Self>) {
        self.set_state(SignInState::Starting, cx);

        let client = self.client.clone();
        self._task = Some(cx.spawn(async move |this, cx| {
            let started = {
                let client = client.clone();
                cx.background_spawn(async move {
                    client.start_device_sign_in(&kviqi_api::device_name())
                })
                .await
            };

            let started = match started {
                Ok(started) => started,
                Err(error) => {
                    this.update(cx, |this, cx| {
                        this.set_state(SignInState::Ended(describe(&error).into()), cx)
                    })
                    .ok();
                    return;
                }
            };

            let waiting = SignInState::Waiting {
                user_code: started.user_code.clone().into(),
                verification_url: started.verification_url.clone().into(),
                unreachable: false,
            };
            if this
                .update(cx, |this, cx| this.set_state(waiting, cx))
                .is_err()
            {
                return;
            }

            Self::poll_until_done(this, client, started, cx).await;
        }));
    }

    async fn poll_until_done(
        this: WeakEntity<Self>,
        client: Client,
        started: DeviceSignInStartedData,
        cx: &mut AsyncApp,
    ) {
        let poll_after_seconds = u64::try_from(started.poll_after_seconds).unwrap_or(0);
        let mut tracker = PollTracker::new(poll_after_seconds, &started.expires_at);

        let ended = loop {
            cx.background_executor().timer(tracker.interval()).await;

            if tracker.is_expired(Utc::now()) {
                break SIGN_IN_EXPIRED.to_string();
            }

            let outcome = {
                let client = client.clone();
                let device_code = started.device_code.clone();
                cx.background_spawn(async move { client.poll_device_sign_in(&device_code) })
                    .await
            };

            match tracker.next(outcome) {
                PollStep::Wait { unreachable } => {
                    let shown = this.update(cx, |this, cx| {
                        if let SignInState::Waiting {
                            unreachable: shown, ..
                        } = &mut this.state
                        {
                            *shown = unreachable;
                            cx.notify();
                        }
                    });
                    if shown.is_err() {
                        return;
                    }
                }
                PollStep::Approved(token) => return Self::finish(this, client, token, cx).await,
                PollStep::Ended(message) => break message,
            }
        };

        this.update(cx, |this, cx| {
            this.set_state(SignInState::Ended(ended.into()), cx)
        })
        .ok();
    }

    async fn finish(this: WeakEntity<Self>, client: Client, token: String, cx: &mut AsyncApp) {
        this.update(cx, |this, cx| this.set_state(SignInState::Finishing, cx))
            .ok();

        let (signed_in, notice) = cx
            .background_spawn(async move { session::complete_sign_in(&Keychain, &client, &token) })
            .await;

        this.update(cx, |this, cx| {
            cx.emit(AppEvent::SignedIn {
                client: signed_in,
                server_name: this.server_name.clone(),
                notice,
            });
        })
        .ok();
    }

    fn render_waiting(
        &self,
        user_code: &SharedString,
        verification_url: &SharedString,
        unreachable: bool,
        cx: &mut Context<Self>,
    ) -> Div {
        let open_url = {
            let url = verification_url.clone();
            move |_: &ClickEvent, _: &mut Window, cx: &mut App| {
                if is_web_url(&url) {
                    cx.open_url(&url);
                }
            }
        };

        v_flex()
            .gap_4()
            .child(
                div()
                    .text_sm()
                    .child("Open kviqi in your browser and approve this code:"),
            )
            .child(
                div()
                    .py_4()
                    .rounded(cx.theme().radius)
                    .bg(cx.theme().muted)
                    .text_center()
                    .text_3xl()
                    .font_weight(FontWeight::BOLD)
                    .font_family(cx.theme().mono_font_family.clone())
                    .child(user_code.clone()),
            )
            .child(if is_web_url(verification_url) {
                v_flex()
                    .gap_2()
                    .child(
                        Button::new("open-browser")
                            .primary()
                            .label("Open the browser")
                            .on_click(open_url.clone()),
                    )
                    .child(
                        Link::new("verification-url")
                            .text_xs()
                            .on_click(open_url)
                            .child(verification_url.clone()),
                    )
                    .into_any_element()
            } else {
                Alert::error(
                    "unsafe-verification-url",
                    "The server sent an approval link this app will not open.",
                )
                .into_any_element()
            })
            .child(
                loading(
                    if unreachable {
                        "Can't reach the server, retrying…"
                    } else {
                        "Waiting for you to approve…"
                    },
                    cx,
                )
                .p_0(),
            )
    }

    fn render_state(&self, cx: &mut Context<Self>) -> AnyElement {
        match &self.state {
            SignInState::Ready => Button::new("start")
                .primary()
                .label("Sign in with your browser")
                .on_click(cx.listener(|this, _, _, cx| this.start(cx)))
                .into_any_element(),
            SignInState::Starting => loading("Getting a sign-in code…", cx).into_any_element(),
            SignInState::Finishing => loading("Signing in…", cx).into_any_element(),
            SignInState::Waiting {
                user_code,
                verification_url,
                unreachable,
            } => self
                .render_waiting(user_code, verification_url, *unreachable, cx)
                .into_any_element(),
            SignInState::Ended(message) => v_flex()
                .gap_3()
                .child(Alert::error("sign-in-ended", message.clone()))
                .child(
                    Button::new("restart")
                        .primary()
                        .label("Start again")
                        .on_click(cx.listener(|this, _, _, cx| this.start(cx))),
                )
                .into_any_element(),
        }
    }
}

impl Render for SignInScreen {
    fn render(&mut self, _: &mut Window, cx: &mut Context<Self>) -> impl IntoElement {
        let busy = matches!(self.state, SignInState::Starting | SignInState::Finishing);

        centered(
            card(
                format!("Sign in to {}", self.server_name),
                self.client.base_url().to_string(),
                cx,
            )
            .children(insecure_warning(self.client.base_url()))
            .children(
                self.notice
                    .clone()
                    .map(|notice| Alert::info("sign-in-notice", notice)),
            )
            .child(self.render_state(cx))
            .child(
                h_flex().justify_end().child(
                    Button::new("change-server")
                        .ghost()
                        .label("Use another server")
                        .disabled(busy)
                        .on_click(cx.listener(|this, _, _, cx| {
                            cx.emit(AppEvent::ChangeServer(Some(
                                this.client.base_url().to_string(),
                            )))
                        })),
                ),
            ),
        )
    }
}

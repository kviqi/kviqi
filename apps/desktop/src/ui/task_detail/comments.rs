use gpui_kit::component::alert::Alert;
use gpui_kit::component::button::{Button, ButtonVariants as _};
use gpui_kit::component::input::Textarea;
use gpui_kit::component::{ActiveTheme as _, Disableable as _, Sizable as _, h_flex, v_flex};
use gpui_kit::prelude::FluentBuilder as _;
use gpui_kit::*;

use super::TaskDetail;
use crate::ui::items::CommentItem;
use crate::ui::{Loadable, empty, failed_with_retry, format_timestamp, loading};

impl TaskDetail {
    fn render_comment(&self, comment: &CommentItem, is_reply: bool, cx: &mut Context<Self>) -> Div {
        let edited = if comment.is_edited { " · edited" } else { "" };
        let (public_id, author) = (comment.public_id.clone(), comment.author.clone());

        v_flex()
            .gap_1()
            .child(
                h_flex()
                    .gap_2()
                    .child(
                        div()
                            .text_sm()
                            .font_weight(FontWeight::SEMIBOLD)
                            .child(comment.author.clone()),
                    )
                    .child(
                        div()
                            .text_xs()
                            .text_color(cx.theme().muted_foreground)
                            .child(format!("{}{edited}", format_timestamp(&comment.created_at))),
                    ),
            )
            .child(div().text_sm().child(comment.body.clone()))
            .when(!is_reply, |root| {
                root.child(
                    h_flex().child(
                        Button::new(SharedString::from(format!("reply-{}", comment.public_id)))
                            .ghost()
                            .xsmall()
                            .label("Reply")
                            .on_click(cx.listener(move |this, _, window, cx| {
                                this.start_reply(public_id.clone(), author.clone(), window, cx)
                            })),
                    ),
                )
            })
    }

    pub(super) fn render_comments(&self, cx: &mut Context<Self>) -> AnyElement {
        match &self.comments {
            Loadable::Loading => loading("Loading comments…", cx).into_any_element(),
            Loadable::Failed(message) => failed_with_retry(
                "retry-comments",
                message,
                cx.listener(|this, _, _, cx| this.load_comments(cx)),
            )
            .into_any_element(),
            Loadable::Loaded(comments) if comments.is_empty() => {
                empty("No comments yet.", cx).p_0().into_any_element()
            }
            Loadable::Loaded(comments) => v_flex()
                .gap_4()
                .children(comments.iter().map(|root| {
                    v_flex()
                        .gap_2()
                        .child(self.render_comment(root, false, cx))
                        .when(!root.replies.is_empty(), |thread| {
                            thread.child(
                                v_flex()
                                    .ml_4()
                                    .pl_3()
                                    .gap_3()
                                    .border_l_2()
                                    .border_color(cx.theme().border)
                                    .children(
                                        root.replies
                                            .iter()
                                            .map(|reply| self.render_comment(reply, true, cx)),
                                    ),
                            )
                        })
                }))
                .into_any_element(),
        }
    }

    pub(super) fn render_composer(&self, cx: &mut Context<Self>) -> impl IntoElement {
        v_flex()
            .gap_2()
            .p_4()
            .border_t_1()
            .border_color(cx.theme().border)
            .children(self.reply_to.as_ref().map(|target| {
                h_flex()
                    .gap_2()
                    .text_xs()
                    .text_color(cx.theme().muted_foreground)
                    .child(format!("Replying to {}", target.author))
                    .child(
                        Button::new("cancel-reply")
                            .ghost()
                            .xsmall()
                            .label("Cancel")
                            .on_click(cx.listener(|this, _, _, cx| {
                                this.reply_to = None;
                                cx.notify();
                            })),
                    )
            }))
            .child(Textarea::new(&self.composer).disabled(self.posting))
            .children(
                self.post_error
                    .clone()
                    .map(|error| Alert::error("post-error", error)),
            )
            .child(
                h_flex().justify_end().child(
                    Button::new("post-comment")
                        .primary()
                        .label(if self.reply_to.is_some() {
                            "Reply"
                        } else {
                            "Comment"
                        })
                        .loading(self.posting)
                        .disabled(self.posting)
                        .on_click(cx.listener(|this, _, window, cx| this.post(window, cx))),
                ),
            )
    }
}

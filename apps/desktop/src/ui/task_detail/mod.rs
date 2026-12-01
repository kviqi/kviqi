mod comments;

use gpui_kit::component::input::TextareaState;
use gpui_kit::component::scroll::ScrollableElement as _;
use gpui_kit::component::text::TextView;
use gpui_kit::component::{ActiveTheme as _, v_flex};
use gpui_kit::*;

use super::items::{CommentItem, TaskItem, convert_all};
use super::{Loadable, empty, report_api_error};
use crate::api::{Client, describe, is_web_url};

/// The comment a reply goes under.
struct ReplyTarget {
    public_id: SharedString,
    author: SharedString,
}

/// One task: its details, its comment threads, and a box to comment or reply.
pub struct TaskDetail {
    client: Client,
    task: TaskItem,
    comments: Loadable<Vec<CommentItem>>,
    composer: Entity<TextareaState>,
    reply_to: Option<ReplyTarget>,
    posting: bool,
    post_error: Option<SharedString>,
    _comments_load: Option<Task<()>>,
    _post: Option<Task<()>>,
}

impl TaskDetail {
    pub fn new(
        client: Client,
        task: TaskItem,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) -> Self {
        let composer = cx.new(|cx| {
            TextareaState::new(window, cx)
                .placeholder("Write a comment…")
                .auto_grow(3, 10)
        });

        let mut detail = Self {
            client,
            task,
            comments: Loadable::Loading,
            composer,
            reply_to: None,
            posting: false,
            post_error: None,
            _comments_load: None,
            _post: None,
        };
        detail.load_comments(cx);
        detail
    }

    pub fn task_public_id(&self) -> &SharedString {
        &self.task.public_id
    }

    fn load_comments(&mut self, cx: &mut Context<Self>) {
        self.comments = Loadable::Loading;
        cx.notify();

        let client = self.client.clone();
        let task_id = self.task.public_id.clone();
        self._comments_load = Some(cx.spawn(async move |this, cx| {
            let result = cx
                .background_spawn(async move { client.task_comments(&task_id).map(convert_all) })
                .await;

            this.update(cx, |this, cx| {
                this.comments = Loadable::from_result(result, cx);
                cx.notify();
            })
            .ok();
        }));
    }

    fn start_reply(
        &mut self,
        public_id: SharedString,
        author: SharedString,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        self.reply_to = Some(ReplyTarget { public_id, author });
        self.composer
            .update(cx, |composer, cx| composer.focus(window, cx));
        cx.notify();
    }

    /// Adds a comment the server just created to the loaded threads.
    fn add_comment(&mut self, comment: CommentItem) {
        let Loadable::Loaded(comments) = &mut self.comments else {
            return;
        };

        let parent = comment.parent_public_id.as_deref().and_then(|parent_id| {
            comments
                .iter_mut()
                .find(|root| root.public_id.as_ref() == parent_id)
        });
        match parent {
            Some(root) => root.replies.push(comment),
            None => comments.push(comment),
        }
    }

    fn post(&mut self, window: &mut Window, cx: &mut Context<Self>) {
        if self.posting {
            return;
        }

        let body = self.composer.read(cx).value().trim().to_string();
        if body.is_empty() {
            self.post_error = Some("Write something first.".into());
            cx.notify();
            return;
        }

        self.posting = true;
        self.post_error = None;
        cx.notify();

        let client = self.client.clone();
        let task_id = self.task.public_id.clone();
        let parent_id = self
            .reply_to
            .as_ref()
            .map(|target| target.public_id.clone());
        self._post = Some(cx.spawn_in(window, async move |this, cx| {
            let result = cx
                .background_spawn(async move {
                    client
                        .create_comment(&task_id, &body, parent_id.as_deref())
                        .map(CommentItem::from)
                })
                .await;

            this.update_in(cx, |this, window, cx| {
                this.posting = false;
                match result {
                    Ok(comment) => {
                        this.reply_to = None;
                        this.composer
                            .update(cx, |composer, cx| composer.set_value("", window, cx));
                        this.add_comment(comment);
                    }
                    Err(error) => {
                        report_api_error(&error, cx);
                        this.post_error = Some(describe(&error).into());
                    }
                }
                cx.notify();
            })
            .ok();
        }));
    }
}

impl Render for TaskDetail {
    fn render(&mut self, _: &mut Window, cx: &mut Context<Self>) -> impl IntoElement {
        let description = match &self.task.description {
            Some(description) => TextView::markdown(
                SharedString::from(format!("description-{}", self.task.public_id)),
                description.clone(),
            )
            .selectable(true)
            // Only web links leave the app; file:, custom handlers and the like are ignored.
            .on_link_click(|url, _, _, cx| {
                if is_web_url(url) {
                    cx.open_url(url);
                }
            })
            .into_any_element(),
            None => empty("No description.", cx).p_0().into_any_element(),
        };

        v_flex()
            .size_full()
            .child(
                v_flex()
                    .flex_1()
                    .min_h_0()
                    .p_6()
                    .gap_4()
                    .overflow_y_scrollbar()
                    .child(
                        v_flex()
                            .gap_1()
                            .child(
                                div()
                                    .text_xl()
                                    .font_weight(FontWeight::SEMIBOLD)
                                    .child(self.task.title.clone()),
                            )
                            .child(
                                div()
                                    .text_sm()
                                    .text_color(cx.theme().muted_foreground)
                                    .child(self.task.status_name.clone()),
                            ),
                    )
                    .child(description)
                    .child(
                        div()
                            .pt_4()
                            .border_t_1()
                            .border_color(cx.theme().border)
                            .font_weight(FontWeight::SEMIBOLD)
                            .child("Comments"),
                    )
                    .child(self.render_comments(cx)),
            )
            .child(self.render_composer(cx))
    }
}

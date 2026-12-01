use gpui_kit::component::list::ListItem;
use gpui_kit::component::scroll::ScrollableElement as _;
use gpui_kit::component::{ActiveTheme as _, v_flex};
use gpui_kit::*;

use super::MainScreen;
use crate::ui::items::TaskItem;
use crate::ui::{Loadable, empty, failed_with_retry, loading};

impl MainScreen {
    pub(super) fn render_tasks(&self, cx: &mut Context<Self>) -> AnyElement {
        let Some(container) = &self.selected_container else {
            return empty("Pick a container in the sidebar.", cx).into_any_element();
        };

        let selected = self.selected_task_id(cx);
        let body = match &self.tasks {
            None | Some(Loadable::Loading) => loading("Loading tasks…", cx).into_any_element(),
            Some(Loadable::Failed(message)) => failed_with_retry(
                "retry-tasks",
                message,
                cx.listener(|this, _, _, cx| this.load_tasks(cx)),
            )
            .p_4()
            .into_any_element(),
            Some(Loadable::Loaded(tasks)) if tasks.is_empty() => {
                empty("No open tasks here.", cx).into_any_element()
            }
            Some(Loadable::Loaded(tasks)) => v_flex()
                .flex_1()
                .min_h_0()
                .overflow_y_scrollbar()
                .children(
                    tasks
                        .iter()
                        .map(|task| Self::render_task_row(task, selected.as_ref(), cx)),
                )
                .into_any_element(),
        };

        v_flex()
            .size_full()
            .child(
                v_flex()
                    .px_4()
                    .py_3()
                    .border_b_1()
                    .border_color(cx.theme().border)
                    .child(
                        div()
                            .font_weight(FontWeight::SEMIBOLD)
                            .child(container.name.clone()),
                    )
                    .child(
                        div()
                            .text_xs()
                            .text_color(cx.theme().muted_foreground)
                            .child("Open tasks"),
                    ),
            )
            .child(body)
            .into_any_element()
    }

    fn render_task_row(
        task: &TaskItem,
        selected: Option<&SharedString>,
        cx: &mut Context<Self>,
    ) -> ListItem {
        let comments = match task.comments_count {
            0 => String::new(),
            1 => " · 1 comment".to_string(),
            count => format!(" · {count} comments"),
        };
        let public_id = task.public_id.clone();

        ListItem::new(SharedString::from(format!("task-{}", task.public_id)))
            .selected(selected == Some(&task.public_id))
            .on_click(
                cx.listener(move |this, _, window, cx| this.select_task(&public_id, window, cx)),
            )
            .child(
                v_flex()
                    .gap_0p5()
                    .child(div().text_sm().child(task.title.clone()))
                    .child(
                        div()
                            .text_xs()
                            .text_color(cx.theme().muted_foreground)
                            .child(format!("{}{comments}", task.status_name)),
                    ),
            )
    }
}

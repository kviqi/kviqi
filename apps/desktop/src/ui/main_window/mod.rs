mod sidebar;
mod task_list;

use gpui_kit::component::alert::Alert;
use gpui_kit::component::{ActiveTheme as _, h_flex, v_flex};
use gpui_kit::*;

use super::items::{ContainerItem, TaskItem, convert_all};
use super::task_detail::TaskDetail;
use super::{AppEvent, Loadable, empty};
use crate::api::Client;

const TASK_LIST_WIDTH: Pixels = px(340.);

/// The signed-in window: containers in the sidebar, a container's tasks, and the selected task.
pub struct MainScreen {
    client: Client,
    server_name: SharedString,
    notice: Option<SharedString>,
    containers: Loadable<Vec<ContainerItem>>,
    selected_container: Option<ContainerItem>,
    tasks: Option<Loadable<Vec<TaskItem>>>,
    detail: Option<Entity<TaskDetail>>,
    signing_out: bool,
    _containers_load: Option<Task<()>>,
    _tasks_load: Option<Task<()>>,
}

impl EventEmitter<AppEvent> for MainScreen {}

impl MainScreen {
    pub fn new(
        client: Client,
        server_name: String,
        notice: Option<String>,
        cx: &mut Context<Self>,
    ) -> Self {
        let mut screen = Self {
            client,
            server_name: server_name.into(),
            notice: notice.map(Into::into),
            containers: Loadable::Loading,
            selected_container: None,
            tasks: None,
            detail: None,
            signing_out: false,
            _containers_load: None,
            _tasks_load: None,
        };
        screen.load_containers(cx);
        screen
    }

    fn load_containers(&mut self, cx: &mut Context<Self>) {
        self.containers = Loadable::Loading;
        cx.notify();

        let client = self.client.clone();
        self._containers_load = Some(cx.spawn(async move |this, cx| {
            let result = cx
                .background_spawn(async move {
                    client
                        .navigation()
                        .map(|navigation| convert_all(navigation.containers))
                })
                .await;

            this.update(cx, |this, cx| {
                this.containers = Loadable::from_result(result, cx);
                cx.notify();
            })
            .ok();
        }));
    }

    fn select_container(&mut self, public_id: &SharedString, cx: &mut Context<Self>) {
        let Loadable::Loaded(containers) = &self.containers else {
            return;
        };
        self.selected_container = containers
            .iter()
            .find(|container| &container.public_id == public_id)
            .cloned();
        self.detail = None;
        self.load_tasks(cx);
    }

    fn load_tasks(&mut self, cx: &mut Context<Self>) {
        let Some(container) = &self.selected_container else {
            return;
        };

        self.tasks = Some(Loadable::Loading);
        cx.notify();

        let client = self.client.clone();
        let container_id = container.public_id.clone();
        // Replacing the task drops the previous load, so a slow answer for
        // another container never lands here.
        self._tasks_load = Some(cx.spawn(async move |this, cx| {
            let result = cx
                .background_spawn(
                    async move { client.container_tasks(&container_id).map(convert_all) },
                )
                .await;

            this.update(cx, |this, cx| {
                this.tasks = Some(Loadable::from_result(result, cx));
                cx.notify();
            })
            .ok();
        }));
    }

    fn selected_task_id(&self, cx: &App) -> Option<SharedString> {
        self.detail
            .as_ref()
            .map(|detail| detail.read(cx).task_public_id().clone())
    }

    fn select_task(
        &mut self,
        public_id: &SharedString,
        window: &mut Window,
        cx: &mut Context<Self>,
    ) {
        if self.selected_task_id(cx).as_ref() == Some(public_id) {
            return;
        }
        let Some(Loadable::Loaded(tasks)) = &self.tasks else {
            return;
        };
        let Some(task) = tasks.iter().find(|task| &task.public_id == public_id) else {
            return;
        };

        let (client, task) = (self.client.clone(), task.clone());
        self.detail = Some(cx.new(|cx| TaskDetail::new(client, task, window, cx)));
        cx.notify();
    }

    fn sign_out(&mut self, cx: &mut Context<Self>) {
        if self.signing_out {
            return;
        }
        self.signing_out = true;
        cx.emit(AppEvent::SignOut);
        cx.notify();
    }
}

impl Render for MainScreen {
    fn render(&mut self, _: &mut Window, cx: &mut Context<Self>) -> impl IntoElement {
        let detail = match &self.detail {
            Some(detail) => detail.clone().into_any_element(),
            None if self.selected_container.is_some() => {
                empty("Pick a task to see its details and comments.", cx).into_any_element()
            }
            None => div().into_any_element(),
        };

        h_flex()
            .size_full()
            .items_start()
            .child(self.render_sidebar(cx))
            .child(
                v_flex()
                    .flex_1()
                    .h_full()
                    .min_w_0()
                    .children(
                        self.notice
                            .clone()
                            .map(|notice| Alert::info("main-notice", notice).banner()),
                    )
                    .child(
                        h_flex()
                            .flex_1()
                            .min_h_0()
                            .items_start()
                            .child(
                                div()
                                    .w(TASK_LIST_WIDTH)
                                    .h_full()
                                    .flex_shrink_0()
                                    .border_r_1()
                                    .border_color(cx.theme().border)
                                    .child(self.render_tasks(cx)),
                            )
                            .child(div().flex_1().h_full().min_w_0().child(detail)),
                    ),
            )
    }
}

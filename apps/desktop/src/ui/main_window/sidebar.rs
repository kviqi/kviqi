use gpui_kit::component::button::{Button, ButtonVariants as _};
use gpui_kit::component::sidebar::{
    Sidebar, SidebarGroup, SidebarHeader, SidebarMenu, SidebarMenuItem,
};
use gpui_kit::component::{ActiveTheme as _, Disableable as _, Sizable as _, v_flex};
use gpui_kit::*;

use super::MainScreen;
use crate::api::ContainerType;
use crate::ui::items::ContainerItem;
use crate::ui::{Loadable, empty, failed_with_retry, loading};

impl MainScreen {
    pub(super) fn render_sidebar(&self, cx: &mut Context<Self>) -> impl IntoElement {
        let header = SidebarHeader::new().child(
            v_flex()
                .gap_0p5()
                .child(
                    div()
                        .font_weight(FontWeight::SEMIBOLD)
                        .child(self.server_name.clone()),
                )
                .child(
                    div()
                        .text_xs()
                        .text_color(cx.theme().muted_foreground)
                        .child(self.client.base_url().to_string()),
                ),
        );

        let footer = v_flex()
            .w_full()
            .gap_2()
            .children(match &self.containers {
                Loadable::Loading => Some(loading("Loading containers…", cx).into_any_element()),
                Loadable::Failed(message) => Some(
                    failed_with_retry(
                        "retry-containers",
                        message,
                        cx.listener(|this, _, _, cx| this.load_containers(cx)),
                    )
                    .into_any_element(),
                ),
                Loadable::Loaded(containers) if containers.is_empty() => {
                    Some(empty("You have no containers yet.", cx).into_any_element())
                }
                Loadable::Loaded(_) => None,
            })
            .child(
                Button::new("sign-out")
                    .ghost()
                    .small()
                    .label("Sign out")
                    .loading(self.signing_out)
                    .disabled(self.signing_out)
                    .on_click(cx.listener(|this, _, _, cx| this.sign_out(cx))),
            );

        let groups = match &self.containers {
            Loadable::Loaded(containers) => [
                ("Projects", ContainerType::Project),
                ("Sprints", ContainerType::Sprint),
                ("Lists", ContainerType::List),
                ("Other", ContainerType::Unknown),
            ]
            .into_iter()
            .filter_map(|(label, container_type)| {
                let items: Vec<SidebarMenuItem> = containers
                    .iter()
                    .filter(|container| container.container_type == container_type)
                    .map(|container| self.render_container_item(container, cx))
                    .collect();
                (!items.is_empty())
                    .then(|| SidebarGroup::new(label).child(SidebarMenu::new().children(items)))
            })
            .collect(),
            _ => Vec::new(),
        };

        Sidebar::new("containers")
            .collapsible(false)
            .header(header)
            .children(groups)
            .footer(footer)
    }

    fn render_container_item(
        &self,
        container: &ContainerItem,
        cx: &mut Context<Self>,
    ) -> SidebarMenuItem {
        let is_active = self
            .selected_container
            .as_ref()
            .is_some_and(|selected| selected.public_id == container.public_id);
        let public_id = container.public_id.clone();

        SidebarMenuItem::new(container.name.clone())
            .active(is_active)
            .on_click(cx.listener(move |this, _, _, cx| this.select_container(&public_id, cx)))
    }
}

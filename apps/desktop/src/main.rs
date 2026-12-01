//! kviqi desktop: a native client for a kviqi server.

#![cfg_attr(test, allow(clippy::unwrap_used, clippy::expect_used))]

mod api;
mod auth;
mod messages;
mod session;
mod ui;
mod version;

use gpui_kit::*;

use ui::app::KviqiApp;

fn main() {
    gpui_kit::application()
        .with_assets(gpui_kit::assets::Assets)
        .run(|cx| {
            gpui_kit::init(cx);

            let options = WindowOptions {
                titlebar: Some(TitlebarOptions {
                    title: Some("kviqi".into()),
                    ..Default::default()
                }),
                window_bounds: Some(WindowBounds::Windowed(Bounds::centered(
                    None,
                    size(px(1200.), px(800.)),
                    cx,
                ))),
                window_min_size: Some(size(px(800.), px(500.))),
                app_id: Some("com.kviqi.desktop".into()),
                ..Default::default()
            };

            if let Err(error) = gpui_kit::open_window(options, cx, |window, cx| {
                cx.new(|cx| KviqiApp::new(window, cx))
            }) {
                eprintln!("kviqi desktop could not open a window: {error:#}");
                cx.quit();
            }
        });
}

//! What the screens show, converted once when it arrives from the server.
//!
//! Text the screens render every frame is a [`SharedString`], so rendering
//! clones a reference count instead of the text.

use gpui_kit::SharedString;

use crate::api::{ContainerTaskData, ContainerType, SidebarContainerData, TaskCommentData};

/// A container in the sidebar.
#[derive(Clone, Debug, PartialEq)]
pub struct ContainerItem {
    pub public_id: SharedString,
    pub name: SharedString,
    pub container_type: ContainerType,
}

impl From<SidebarContainerData> for ContainerItem {
    fn from(container: SidebarContainerData) -> Self {
        Self {
            public_id: container.public_id.into(),
            name: container.name.into(),
            container_type: container.r#type,
        }
    }
}

/// A task in a container's list, and in the task sheet.
#[derive(Clone, Debug, PartialEq)]
pub struct TaskItem {
    pub public_id: SharedString,
    pub title: SharedString,
    /// The task's status in the container it is listed in.
    pub status_name: SharedString,
    pub comments_count: i64,
    /// The trimmed description, or `None` when it is empty.
    pub description: Option<SharedString>,
}

impl From<ContainerTaskData> for TaskItem {
    fn from(task: ContainerTaskData) -> Self {
        Self {
            public_id: task.public_id.into(),
            title: task.title.into(),
            status_name: task.viewed_status.name.into(),
            comments_count: task.comments_count,
            description: task
                .description
                .as_deref()
                .map(str::trim)
                .filter(|description| !description.is_empty())
                .map(|description| SharedString::from(description.to_string())),
        }
    }
}

/// A comment, with its replies when it starts a thread.
#[derive(Clone, Debug, PartialEq)]
pub struct CommentItem {
    pub public_id: SharedString,
    pub author: SharedString,
    pub body: SharedString,
    /// ISO 8601.
    pub created_at: String,
    pub is_edited: bool,
    pub parent_public_id: Option<String>,
    pub replies: Vec<CommentItem>,
}

impl From<TaskCommentData> for CommentItem {
    fn from(comment: TaskCommentData) -> Self {
        Self {
            public_id: comment.public_id.into(),
            author: comment.author.name.into(),
            body: comment.body.into(),
            created_at: comment.created_at,
            is_edited: comment.edited_at.is_some(),
            parent_public_id: comment.parent_public_id,
            replies: comment.replies.into_iter().map(Self::from).collect(),
        }
    }
}

/// Converts every item of a list.
pub fn convert_all<T, U: From<T>>(items: Vec<T>) -> Vec<U> {
    items.into_iter().map(U::from).collect()
}

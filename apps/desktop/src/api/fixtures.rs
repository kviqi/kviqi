//! Full payloads, shaped like the PHP `Data` classes serialize them, so a
//! change on the server that breaks these types shows up here first.

use kviqi_api::generated::enums::StatusType;
use kviqi_api::generated::navigation::NavigationData;

use super::*;

/// `App\Actions\Navigation\Data\NavigationData`
const NAVIGATION: &str = r#"{
    "containers": [
        {
            "public_id": "prj0000001",
            "name": "Website",
            "type": "project",
            "sprint_series": null,
            "sprint_series_role": null
        },
        {
            "public_id": "spr0000001",
            "name": "Sprint 12",
            "type": "sprint",
            "sprint_series": { "public_id": "ser0000001", "name": "Platform" },
            "sprint_series_role": "current"
        },
        {
            "public_id": "lst0000001",
            "name": "Ideas",
            "type": "list",
            "sprint_series": null,
            "sprint_series_role": null
        }
    ],
    "status_sets": [
        { "key": "default", "name": "Default", "statuses": [{ "key": "todo", "color": "gray" }, { "key": "done", "color": null }] }
    ]
}"#;

/// One `App\Actions\Task\Data\ContainerTaskData`, as `GET /containers/{id}/tasks` lists it.
const CONTAINER_TASKS: &str = r##"[
    {
        "public_id": "tsk0000001",
        "is_main_container": true,
        "type": "bug",
        "title": "Login button does nothing",
        "description": "Steps:\n\n1. Open **login**\n2. Click",
        "due_date": "2026-11-20",
        "time_estimate_minutes": 90,
        "sprint_points": 3,
        "priority": "high",
        "roi": null,
        "sort_order": 1024,
        "main_container": {
            "public_id": "prj0000001",
            "type": "project",
            "name": "Website",
            "is_ended": false
        },
        "main_status": {
            "key": "in_progress",
            "name": "In progress",
            "color": "#3b82f6",
            "sort_order": 2,
            "type": "active"
        },
        "viewed_container": {
            "public_id": "prj0000001",
            "type": "project",
            "name": "Website",
            "is_ended": false
        },
        "viewed_status": {
            "key": "in_progress",
            "name": "In progress",
            "color": null,
            "sort_order": 2,
            "type": "active"
        },
        "team": null,
        "assignees": [
            { "name": "Ada", "email": "ada@example.com", "is_agent": false }
        ],
        "is_agent_working": false,
        "stakeholders": [{ "name": "Bo", "stack_role": "member" }],
        "secondary_placements": [
            {
                "container": {
                    "public_id": "spr0000001",
                    "type": "sprint",
                    "name": "Sprint 12",
                    "is_ended": false
                },
                "status": {
                    "key": "todo",
                    "name": "To do",
                    "color": null,
                    "sort_order": 1,
                    "type": "open"
                },
                "sort_order": 512,
                "created_at": "2026-11-01T08:00:00+00:00",
                "updated_at": "2026-11-02T08:00:00+00:00"
            }
        ],
        "tags": [
            {
                "public_id": "tag0000001",
                "name": "frontend",
                "color": "blue",
                "scope": "local",
                "container_public_id": "prj0000001",
                "stack_public_id": "stk0000001"
            }
        ],
        "is_subtask": false,
        "parent": null,
        "comments_count": 2,
        "subtasks_count": 0,
        "created_at": "2026-11-01T08:00:00+00:00",
        "updated_at": "2026-11-09T16:45:12+00:00"
    },
    {
        "public_id": "tsk0000002",
        "is_main_container": false,
        "type": "idea",
        "title": "Dark mode",
        "description": null,
        "due_date": null,
        "time_estimate_minutes": null,
        "sprint_points": null,
        "priority": null,
        "roi": "medium",
        "sort_order": 2048,
        "main_container": {
            "public_id": "lst0000001",
            "type": "list",
            "name": "Ideas",
            "is_ended": false
        },
        "main_status": {
            "key": "new",
            "name": "New",
            "color": null,
            "sort_order": 1,
            "type": "open"
        },
        "viewed_container": {
            "public_id": "prj0000001",
            "type": "project",
            "name": "Website",
            "is_ended": false
        },
        "viewed_status": {
            "key": "backlog",
            "name": "Backlog",
            "color": null,
            "sort_order": 1,
            "type": "open"
        },
        "team": { "key": "web", "name": "Web" },
        "assignees": [],
        "is_agent_working": true,
        "stakeholders": [],
        "secondary_placements": [],
        "tags": [],
        "is_subtask": true,
        "parent": {
            "public_id": "tsk0000001",
            "title": "Login button does nothing",
            "status": {
                "key": "in_progress",
                "name": "In progress",
                "color": null,
                "sort_order": 2,
                "type": "active"
            }
        },
        "comments_count": 0,
        "subtasks_count": 0,
        "created_at": "2026-11-03T08:00:00+00:00",
        "updated_at": "2026-11-03T08:00:00+00:00"
    }
]"##;

#[test]
fn reads_a_full_navigation_payload() {
    let navigation: NavigationData = serde_json::from_str(NAVIGATION).expect("navigation");

    let types: Vec<ContainerType> = navigation
        .containers
        .iter()
        .map(|container| container.r#type)
        .collect();
    assert_eq!(
        types,
        [
            ContainerType::Project,
            ContainerType::Sprint,
            ContainerType::List
        ]
    );
    assert_eq!(navigation.containers[1].name, "Sprint 12");
}

#[test]
fn reads_full_container_task_payloads() {
    let tasks: Vec<ContainerTaskData> =
        serde_json::from_str(CONTAINER_TASKS).expect("container tasks");

    assert_eq!(tasks.len(), 2);
    assert_eq!(tasks[0].title, "Login button does nothing");
    assert_eq!(tasks[0].viewed_status.r#type, StatusType::Active);
    assert_eq!(tasks[0].comments_count, 2);
    assert_eq!(tasks[1].description, None);
    assert_eq!(tasks[1].viewed_status.name, "Backlog");
}

#[test]
fn tolerates_enum_values_added_later() {
    let container: SidebarContainerData = serde_json::from_str(
        r#"{"public_id":"x000000001","name":"Board","type":"board","sprint_series":null,"sprint_series_role":null}"#,
    )
    .expect("container");

    assert_eq!(container.r#type, ContainerType::Unknown);
}

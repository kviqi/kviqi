declare namespace App {
    namespace Actions {
        namespace Activity {
            namespace Data {
                export type ActivityData = {
                    readonly id: string;
                    readonly kind: App.Enums.ActivityKind;
                    readonly title: string;
                    readonly body: string;
                    readonly actor_name: string | null;
                    readonly is_read: boolean;
                    readonly is_archived: boolean;
                    readonly from_agent: boolean;
                    readonly created_at: string;
                    readonly task_public_id: string | null;
                };
                export type ArchiveAllActivityData = {
                    readonly from_agent: boolean | null;
                    readonly ids: string[] | null;
                };
                export type RemindActivityGroupData = {
                    readonly remind_at: string | null;
                };
            }
        }
        namespace Agent {
            namespace Data {
                export type AgentData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly avatar_emoji: string | null;
                    readonly kind: App.Enums.AgentKind;
                    readonly instructions: string | null;
                    readonly tools: string[];
                    readonly model: string | null;
                    readonly active: boolean;
                    readonly plan_first: boolean;
                    readonly can_plan_first: boolean;
                    readonly run_cost_cap_usd: number | null;
                    readonly owner_name: string | null;
                    readonly is_own: boolean;
                    readonly is_shared: boolean;
                    readonly is_usable: boolean;
                    readonly can_edit: boolean;
                    readonly can_delete: boolean;
                    readonly runtime_public_id: string | null;
                    readonly runtime_name: string | null;
                    readonly runtime_is_online: boolean;
                    readonly tool: string | null;
                    readonly total_cost_usd: number;
                    readonly is_working: boolean;
                };
                export type AssignableAgentData = {
                    readonly name: string;
                    readonly email: string;
                    readonly is_agent: boolean;
                    readonly avatar_emoji: string | null;
                    readonly plan_first: boolean;
                    readonly can_plan_first: boolean;
                };
                export type CreateAgentData = {
                    readonly name: string;
                    readonly kind: App.Enums.AgentKind;
                    readonly runtime_public_id: string;
                    readonly tool: string;
                    readonly instructions: string | null;
                    readonly tools: string[];
                    readonly model: string | null;
                    readonly avatar_emoji: string | null;
                    readonly plan_first: boolean;
                    readonly run_cost_cap_usd: number | null;
                };
                export type SetAgentAvatarData = {
                    readonly avatar_emoji: string | null;
                };
                export type UpdateAgentData = {
                    readonly name: string;
                    readonly kind: App.Enums.AgentKind;
                    readonly active: boolean;
                    readonly runtime_public_id: string;
                    readonly tool: string;
                    readonly instructions: string | null;
                    readonly tools: string[] | null;
                    readonly model: string | null;
                    readonly avatar_emoji?: string | null;
                    readonly plan_first: boolean | null;
                    readonly run_cost_cap_usd?: number | null;
                };
            }
        }
        namespace AgentApproval {
            namespace Data {
                export type AgentActionResultData = {
                    readonly status: App.Enums.AgentActionOutcome;
                    readonly approval_id: string | null;
                    readonly result: string;
                };
                export type AgentApprovalContainerData = {
                    readonly public_id: string;
                    readonly name: string;
                };
                export type AgentApprovalData = {
                    readonly public_id: string;
                    readonly kind: App.Enums.AgentApprovalKind;
                    readonly status: App.Enums.AgentApprovalStatus;
                    readonly task: App.Actions.AgentApproval.Data.AgentApprovalTaskData | null;
                    readonly task_title: string | null;
                    readonly container: App.Actions.AgentApproval.Data.AgentApprovalContainerData | null;
                    readonly subtasks:
                        | App.Actions.AgentApproval.Data.AgentApprovalSubtaskData[]
                        | null;
                    readonly tasks:
                        | App.Actions.AgentApproval.Data.AgentApprovalSubtaskData[]
                        | null;
                    readonly created_tasks:
                        | App.Actions.AgentApproval.Data.AgentApprovalTaskData[]
                        | null;
                    readonly task_changes:
                        | App.Actions.AgentApproval.Data.AgentApprovalTaskChangeData[]
                        | null;
                    readonly from_status: string | null;
                    readonly to_status: string | null;
                    readonly body: string | null;
                    readonly recipient: string | null;
                    readonly email_subject: string | null;
                    readonly routine: App.Actions.AgentApproval.Data.ProposedRoutineData | null;
                    readonly routine_change: App.Actions.AgentApproval.Data.ProposedRoutineChangeData | null;
                    readonly file: App.Actions.AgentApproval.Data.ProposedFileData | null;
                    readonly outside_call: App.Actions.AgentApproval.Data.ProposedOutsideCallData | null;
                    readonly private_note: string | null;
                    readonly expires_at: string;
                    readonly decided_at: string | null;
                    readonly result_message: string | null;
                    readonly requester_name: string | null;
                    readonly can_decide: boolean;
                };
                export type AgentApprovalSubtaskData = {
                    readonly title: string;
                    readonly description: string | null;
                };
                export type AgentApprovalTaskChangeData = {
                    readonly task: App.Actions.AgentApproval.Data.AgentApprovalTaskData | null;
                    readonly task_title: string;
                    readonly changes: App.Actions.AgentApproval.Data.ProposedTaskFieldChangeData[];
                };
                export type AgentApprovalTaskData = {
                    readonly public_id: string;
                    readonly title: string;
                };
                export type ApproveAgentActionData = {
                    readonly tasks:
                        | App.Actions.AgentApproval.Data.ProposedSubtaskData[]
                        | null;
                };
                export type ProposeSubtasksData = {
                    readonly subtasks: App.Actions.AgentApproval.Data.ProposedSubtaskData[];
                };
                export type ProposeTaskChangesData = {
                    readonly changes: App.Actions.AgentApproval.Data.ProposedTaskChangeData[];
                };
                export type ProposeTaskStatusChangeData = {
                    readonly task: string;
                    readonly status: string;
                };
                export type ProposeTasksData = {
                    readonly tasks: App.Actions.AgentApproval.Data.ProposedSubtaskData[];
                };
                export type ProposedFileData = {
                    readonly name: string;
                    readonly project_name: string;
                    readonly task_title: string | null;
                    readonly is_new_version: boolean;
                    readonly size: number;
                    readonly preview: string;
                    readonly truncated: boolean;
                };
                export type ProposedFileTextData = {
                    readonly name: string;
                    readonly content: string;
                };
                export type ProposedOutsideCallData = {
                    readonly connection: string;
                    readonly tool: string;
                    readonly arguments: string;
                };
                export type ProposedRoutineChangeData = {
                    readonly routine_public_id: string;
                    readonly routine_name: string;
                    readonly kind: App.Enums.RoutineChangeProposal;
                    readonly changes: App.Actions.AgentApproval.Data.ProposedRoutineFieldChangeData[];
                    readonly emails_anyone: boolean;
                };
                export type ProposedRoutineData = {
                    readonly name: string;
                    readonly agent_name: string;
                    readonly schedule_description: string;
                    readonly timezone: string;
                    readonly scope_name: string | null;
                    readonly instructions: string;
                    readonly skill_names: string[];
                    readonly permissions: App.Actions.Routine.Data.RoutinePermissionsData;
                    readonly delivery_description: string;
                    readonly allowed_recipients: string[] | null;
                    readonly emails_anyone: boolean;
                };
                export type ProposedRoutineFieldChangeData = {
                    readonly field: string;
                    readonly from: string;
                    readonly to: string;
                    readonly becomes_do_it: boolean;
                };
                export type ProposedSubtaskData = {
                    readonly title: string;
                    readonly description: string | null;
                };
                export type ProposedTaskChangeData = {
                    readonly task: string;
                    readonly title: string | null;
                    readonly description: string | null;
                    readonly status: string | null;
                    readonly priority: string | null;
                    readonly roi: string | null;
                    readonly due_date: string | null;
                    readonly time_estimate_minutes: number | null;
                    readonly sprint_points: number | null;
                    readonly team: string | null;
                    readonly tags: string[] | null;
                    readonly assignee: string | null;
                    readonly assignees: string[] | null;
                    readonly stakeholders: string[] | null;
                    readonly type: string | null;
                };
                export type ProposedTaskFieldChangeData = {
                    readonly field: App.Enums.TaskChangeField;
                    readonly from: string | null;
                    readonly to: string | null;
                };
                export type SaveProjectFileData = {
                    readonly name: string;
                    readonly content: string;
                };
            }
        }
        namespace AgentConnection {
            namespace Data {
                export type ConnectionData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly slug: string;
                    readonly url: string;
                    readonly has_token: boolean;
                    readonly auth: App.Enums.ConnectionAuth;
                    readonly is_signed_in: boolean;
                    readonly tools_refreshed_at: string | null;
                    readonly refresh_error: string | null;
                    readonly tools: App.Actions.AgentConnection.Data.ConnectionToolData[];
                    readonly agents: App.Actions.AgentConnection.Data.ConnectionGranteeData[];
                    readonly runtimes: App.Actions.AgentConnection.Data.ConnectionGranteeData[];
                };
                export type ConnectionGrantData = {
                    readonly agent: string | null;
                    readonly runtime: string | null;
                };
                export type ConnectionGranteeData = {
                    readonly public_id: string;
                    readonly name: string;
                };
                export type ConnectionGranteesData = {
                    readonly agents: App.Actions.AgentConnection.Data.ConnectionGranteeData[];
                    readonly runtimes: App.Actions.AgentConnection.Data.ConnectionGranteeData[];
                };
                export type ConnectionToolData = {
                    readonly name: string;
                    readonly gateway_name: string;
                    readonly title: string | null;
                    readonly description: string | null;
                    readonly is_read_only: boolean;
                    readonly mode: App.Enums.RoutinePermission;
                };
                export type SaveConnectionData = {
                    readonly name: string;
                    readonly url: string;
                    readonly token: string | null;
                    readonly clear_token: boolean;
                    readonly oauth: boolean;
                };
                export type SetConnectionToolModeData = {
                    readonly tool: string;
                    readonly mode: App.Enums.RoutinePermission;
                };
            }
        }
        namespace AgentFollowUp {
            namespace Data {
                export type AgentFollowUpData = {
                    readonly public_id: string;
                    readonly due_at: string;
                    readonly note: string;
                    readonly status: App.Enums.AgentFollowUpStatus;
                    readonly task_public_id: string | null;
                };
                export type ScheduleAgentFollowUpData = {
                    readonly note: string;
                    readonly due_in_hours: number | null;
                    readonly due_at: string | null;
                    readonly task: string | null;
                };
            }
        }
        namespace AgentLane {
            namespace Data {
                export type AgentLaneRuleData = {
                    readonly agent_public_id: string;
                    readonly agent_name: string;
                    readonly agent_avatar_emoji: string | null;
                    readonly agent_kind: App.Enums.AgentKind;
                    readonly listen_status_key: string | null;
                    readonly only_when_assigned: boolean;
                    readonly start_status_key: string | null;
                    readonly done_status_key: string | null;
                    readonly changes_status_key: string | null;
                    readonly waiting_status_key: string | null;
                    readonly is_default: boolean;
                };
                export type SaveAgentLaneRuleData = {
                    readonly listen_status_key: string | null;
                    readonly only_when_assigned: boolean;
                    readonly start_status_key: string | null;
                    readonly done_status_key: string | null;
                    readonly changes_status_key: string | null;
                    readonly waiting_status_key: string | null;
                };
            }
        }
        namespace AgentQuestion {
            namespace Data {
                export type AskOnTaskData = {
                    readonly question: string;
                };
                export type StartAgentWorkData = {
                    readonly agent_public_id: string;
                };
                export type TaskAgentStateData = {
                    readonly agent_public_id: string;
                    readonly agent_name: string;
                    readonly agent_avatar_emoji: string | null;
                    readonly state: App.Enums.TaskAgentState;
                    readonly comment_public_id: string | null;
                    readonly waiting_for_name: string | null;
                    readonly waiting_for_you: boolean;
                    readonly since: string;
                };
            }
        }
        namespace AgentRun {
            namespace Data {
                export type AgentRunData = {
                    readonly public_id: string;
                    readonly status: App.Enums.AgentRunStatus;
                    readonly is_active: boolean;
                    readonly agent_name: string;
                    readonly agent_public_id: string | null;
                    readonly agent_avatar_emoji: string | null;
                    readonly requester_name: string | null;
                    readonly requester_avatar_emoji: string | null;
                    readonly comment_public_id: string | null;
                    readonly result_comment_public_id: string | null;
                    readonly prompt: string;
                    readonly runtime_name: string | null;
                    readonly summary: string | null;
                    readonly answer: string | null;
                    readonly error_code: string | null;
                    readonly usage: Record<string, any> | null;
                    readonly cost_usd: number | null;
                    readonly started_at: string | null;
                    readonly finished_at: string | null;
                    readonly progress_text: string | null;
                    readonly progress_percent: number | null;
                    readonly created_at: string;
                    readonly updated_at: string;
                };
                export type AgentRunEventData = {
                    readonly seq: number;
                    readonly type: string;
                    readonly payload: Record<string, any>;
                    readonly created_at: string | null;
                };
                export type AgentRunSummaryData = {
                    readonly public_id: string;
                    readonly status: App.Enums.AgentRunStatus;
                    readonly is_active: boolean;
                    readonly prompt: string;
                    readonly task_public_id: string | null;
                    readonly task_title: string | null;
                    readonly container_public_id: string | null;
                    readonly container_name: string | null;
                    readonly cost_usd: number | null;
                    readonly started_at: string | null;
                    readonly finished_at: string | null;
                    readonly created_at: string;
                };
                export type CreateAgentRunData = {
                    readonly agent_public_id: string;
                    readonly prompt: string;
                };
                export type GetTaskAgentPanelData = {
                    readonly with_agents: boolean;
                };
                export type TaskAgentPanelData = {
                    readonly runs: App.Actions.AgentRun.Data.AgentRunData[];
                    readonly agents: App.Actions.Agent.Data.AgentData[] | null;
                    readonly agent_states: App.Actions.AgentQuestion.Data.TaskAgentStateData[];
                };
            }
        }
        namespace AgentRuntime {
            namespace Data {
                export type AgentRuntimeData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly kind: App.Enums.RuntimeKind;
                    readonly agent_kinds: App.Enums.AgentKind[] | null;
                    readonly owner_name: string | null;
                    readonly is_shared: boolean;
                    readonly can_revoke: boolean;
                    readonly daemon_version: string | null;
                    readonly last_seen_at: string | null;
                    readonly revoked_at: string | null;
                    readonly is_online: boolean;
                    readonly tools: App.Actions.AgentRuntime.Data.RuntimeToolData[];
                    readonly unavailable_tools: string[];
                    readonly default_model: string | null;
                };
                export type ApprovePairingData = {
                    readonly user_code: string;
                    readonly name: string | null;
                };
                export type CreateInstallTokenData = {
                    readonly shared: boolean;
                };
                export type InstallTokenData = {
                    readonly token: string;
                    readonly expires_at: string;
                };
                export type PairingStartedData = {
                    readonly device_code: string;
                    readonly user_code: string;
                    readonly verification_url: string;
                    readonly expires_at: string;
                    readonly poll_after_seconds: number;
                };
                export type PairingStatusData = {
                    readonly approved: boolean;
                    readonly runtime_token: string | null;
                    readonly runtime_public_id: string | null;
                };
                export type PollPairingData = {
                    readonly device_code: string;
                    readonly name: string | null;
                };
                export type RenameRuntimeData = {
                    readonly name: string;
                };
                export type RunGatewayData = {
                    readonly path: string;
                    readonly token: string;
                    readonly tools: string[];
                };
                export type RunGitHubData = {
                    readonly token: string;
                    readonly name: string;
                    readonly email: string;
                    readonly requested_by: string | null;
                };
                export type RunManifestData = {
                    readonly run: string;
                    readonly attempt: string;
                    readonly prompt: string;
                    readonly agent: Record<string, any>;
                    readonly context: Record<string, any> | null;
                    readonly gateway: App.Actions.AgentRuntime.Data.RunGatewayData | null;
                    readonly skills:
                        | App.Actions.AgentRuntime.Data.RunSkillData[]
                        | null;
                    readonly github: App.Actions.AgentRuntime.Data.RunGitHubData | null;
                };
                export type RunSkillData = {
                    readonly name: string;
                    readonly description: string;
                    readonly instructions: string;
                    readonly files: App.Actions.AgentRuntime.Data.RunSkillFileData[];
                };
                export type RunSkillFileData = {
                    readonly path: string;
                    readonly content: string;
                };
                export type RuntimeAttemptAckData = {
                    readonly attempt: string;
                    readonly acknowledged_seq: number;
                    readonly fenced: boolean;
                };
                export type RuntimeAttemptReportData = {
                    readonly attempt: string;
                    readonly events: App.Actions.AgentRuntime.Data.RuntimeEventData[];
                    readonly state: App.Enums.AgentRunStatus | null;
                    readonly summary: string | null;
                    readonly error_code: string | null;
                    readonly usage: Record<string, any> | null;
                    readonly pull_request_url: string | null;
                };
                export type RuntimeDownloadData = {
                    readonly platform: unknown;
                    readonly label: string;
                    readonly url: string;
                };
                export type RuntimeEventData = {
                    readonly seq: number;
                    readonly type: string;
                    readonly payload: Record<string, any>;
                };
                export type RuntimeSyncData = {
                    readonly protocol: number;
                    readonly daemon_version: string;
                    readonly capacity: number;
                    readonly capabilities: Record<string, any>;
                    readonly attempts: App.Actions.AgentRuntime.Data.RuntimeAttemptReportData[];
                    readonly fresh_start: boolean;
                };
                export type RuntimeSyncResultData = {
                    readonly attempts: App.Actions.AgentRuntime.Data.RuntimeAttemptAckData[];
                    readonly claims: App.Actions.AgentRuntime.Data.RunManifestData[];
                    readonly poll_after_seconds: number;
                };
                export type RuntimeToolData = {
                    readonly id: string;
                    readonly version: string | null;
                    readonly provider: string | null;
                };
                export type StartPairingData = {
                    readonly name: string;
                };
            }
        }
        namespace AiSettings {
            namespace Data {
                export type AiProviderOptionData = {
                    readonly value: string;
                    readonly label: string;
                    readonly models: string[];
                };
                export type AiSettingsData = {
                    readonly enabled: boolean;
                    readonly provider: App.Enums.AiProvider;
                    readonly model: string;
                    readonly has_api_key: boolean;
                };
                export type AiSettingsPageData = {
                    readonly settings: App.Actions.AiSettings.Data.AiSettingsData;
                    readonly providers: App.Actions.AiSettings.Data.AiProviderOptionData[];
                };
                export type UpdateAiSettingsData = {
                    readonly enabled: boolean;
                    readonly provider: App.Enums.AiProvider;
                    readonly model: string;
                    readonly api_key: string | null;
                };
            }
        }
        namespace ApiRuntime {
            namespace Data {
                export type AddApiRuntimeData = {
                    readonly provider: App.Enums.AiProvider;
                    readonly api_key: string;
                    readonly default_model: string | null;
                    readonly shared: boolean;
                };
            }
        }
        namespace ApiToken {
            namespace Data {
                export type ApiTokenData = {
                    readonly id: number;
                    readonly name: string;
                    readonly last_used_at: string | null;
                    readonly expires_at: string | null;
                    readonly created_at: string;
                };
                export type CreateApiTokenData = {
                    readonly name: string;
                };
                export type CreateApiTokenResultData = {
                    readonly token: string;
                    readonly api_token: App.Actions.ApiToken.Data.ApiTokenData;
                };
                export type IssueApiTokenData = {
                    readonly email: string;
                    readonly password: string;
                    readonly device_name: string;
                    readonly two_factor_code: string | null;
                };
            }
        }
        namespace Bookmark {
            namespace Data {
                export type AddBookmarkData = {
                    readonly kind: App.Enums.BookmarkKind;
                    readonly target_public_id: string;
                    readonly tab: App.Enums.BookmarkTab | null;
                };
                export type BookmarkData = {
                    readonly public_id: string;
                    readonly kind: App.Enums.BookmarkKind;
                    readonly target_public_id: string;
                    readonly name: string;
                    readonly container_type: App.Enums.ContainerType | null;
                    readonly conversation_kind: App.Enums.ConversationKind | null;
                    readonly avatar_emoji: string | null;
                    readonly unread_count: number | null;
                    readonly tab: App.Enums.BookmarkTab | null;
                    readonly container_public_id: string | null;
                };
                export type ReorderBookmarksData = {
                    readonly bookmark_public_ids: string[];
                };
            }
        }
        namespace Changelog {
            namespace Data {
                export type ChangelogEntryData = {
                    readonly version: string;
                    readonly date: string;
                    readonly body: string;
                };
            }
        }
        namespace Container {
            namespace Data {
                export type ChangeContainerDefaultViewData = {
                    readonly default_view: App.Enums.ContainerView;
                };
                export type ContainerData = {
                    readonly public_id: string;
                    readonly type: App.Enums.ContainerType;
                    readonly name: string;
                    readonly description: string | null;
                    readonly visibility: App.Enums.ContainerVisibility;
                    readonly show_description: boolean;
                    readonly show_done_by_default: boolean;
                    readonly default_view: App.Enums.ContainerView;
                    readonly start_date: string | null;
                    readonly end_date: string | null;
                    readonly status_set: App.Actions.StatusSet.Data.StatusSetData;
                    readonly users: App.Actions.Container.Data.ContainerMemberData[];
                    readonly task_count: number;
                    readonly open_task_count: number;
                    readonly saved_views: App.Actions.Container.Data.ContainerSavedViewData[];
                    readonly sprint_series: App.Actions.SprintSeries.Data.SprintSeriesSummaryData | null;
                };
                export type ContainerMemberData = {
                    readonly name: string;
                    readonly email: string;
                };
                export type ContainerSavedViewData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly layout: App.Enums.ContainerView;
                    readonly filters: App.Actions.Container.Data.ContainerTaskFilterData;
                };
                export type ContainerSummaryData = {
                    readonly public_id: string;
                    readonly type: App.Enums.ContainerType;
                    readonly name: string;
                    readonly is_ended: boolean;
                    readonly is_hidden: boolean;
                };
                export type ContainerTaskFilterData = {
                    readonly types: string[];
                    readonly team_keys: string[];
                    readonly priorities: string[];
                    readonly assignee_emails: string[];
                };
                export type CreateContainerData = {
                    readonly type: string;
                    readonly name: string;
                    readonly description: string | null;
                    readonly status_set_key: string;
                    readonly start_date: string | null;
                    readonly end_date: string | null;
                };
                export type LinkProjectChannelData = {
                    readonly channel_public_id: string;
                };
                export type ProjectActivityData = {
                    readonly kind:
                        | 'created'
                        | 'status_changed'
                        | 'commented'
                        | 'noted'
                        | 'added_file';
                    readonly actor: App.Actions.Task.Data.TaskAssigneeData | null;
                    readonly subject_kind: 'task' | 'note' | 'file';
                    readonly subject_public_id: string;
                    readonly subject_label: string;
                    readonly at: string;
                    readonly status_name: string | null;
                    readonly status_type: App.Enums.StatusType | null;
                    readonly on_behalf_of: App.Actions.Task.Data.TaskAssigneeData | null;
                };
                export type ProjectAttentionTaskData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly reason: 'overdue' | 'stuck';
                    readonly due_date: string | null;
                    readonly updated_at: string;
                };
                export type ProjectChannelData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly visibility: App.Enums.ConversationVisibility;
                    readonly is_member: boolean;
                };
                export type ProjectOverviewData = {
                    readonly task_count: number;
                    readonly done_count: number;
                    readonly active_count: number;
                    readonly overdue_count: number;
                    readonly stuck_count: number;
                    readonly due_this_week_count: number;
                    readonly unassigned_count: number;
                    readonly needs_attention: App.Actions.Container.Data.ProjectAttentionTaskData[];
                };
                export type SaveContainerViewData = {
                    readonly name: string;
                    readonly layout: App.Enums.ContainerView;
                    readonly filters: App.Actions.Container.Data.ContainerTaskFilterData;
                };
                export type SidebarContainerData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly type: App.Enums.ContainerType;
                    readonly sprint_series: App.Actions.SprintSeries.Data.SprintSeriesSummaryData | null;
                    readonly sprint_series_role: string | null;
                };
                export type SyncContainerUsersData = {
                    readonly user_emails: string[];
                };
                export type UpdateContainerData = {
                    readonly name: string;
                    readonly description: string | null;
                    readonly status_set_key: string;
                    readonly start_date: string | null;
                    readonly end_date: string | null;
                    readonly visibility?: App.Enums.ContainerVisibility;
                    readonly show_description?: boolean;
                    readonly show_done_by_default?: boolean;
                    readonly new_status_set_name: string | null;
                    readonly sync_users: boolean;
                    readonly user_emails: string[];
                };
            }
        }
        namespace ContainerBrief {
            namespace Data {
                export type ContainerBriefData = {
                    readonly public_id: string;
                    readonly status: App.Enums.ContainerBriefStatus;
                    readonly ran_at: string | null;
                    readonly created_at: string;
                    readonly requested_by_name: string;
                    readonly focus: string | null;
                    readonly finished: App.Actions.ContainerBrief.Data.ContainerBriefItemData[];
                    readonly unfinished: App.Actions.ContainerBrief.Data.ContainerBriefItemData[];
                    readonly in_progress: App.Actions.ContainerBrief.Data.ContainerBriefItemData[];
                    readonly needs_action: App.Actions.ContainerBrief.Data.ContainerBriefItemData[];
                    readonly error_message: string | null;
                };
                export type ContainerBriefItemData = {
                    readonly title: string;
                    readonly detail: string;
                };
                export type ContainerBriefStateData = {
                    readonly can_run: boolean;
                    readonly pending: App.Actions.ContainerBrief.Data.ContainerBriefData | null;
                    readonly latest: App.Actions.ContainerBrief.Data.ContainerBriefData | null;
                    readonly history: App.Actions.ContainerBrief.Data.ContainerBriefData[];
                };
            }
        }
        namespace Conversation {
            namespace Data {
                export type AddConversationAgentData = {
                    readonly agent_public_id: string;
                };
                export type AddConversationMembersData = {
                    readonly emails: string[];
                };
                export type BrowseChannelData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly description: string | null;
                    readonly people_count: number;
                    readonly joined: boolean;
                };
                export type ChannelData = {
                    readonly name: string;
                    readonly visibility: App.Enums.ConversationVisibility;
                    readonly description: string | null;
                };
                export type ChannelToolData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly avatar_emoji: string | null;
                    readonly token_prefix: string;
                    readonly last_used_at: string | null;
                    readonly created_by_name: string | null;
                    readonly created_at: string;
                };
                export type ChatAgentData = {
                    readonly agent: App.Actions.Agent.Data.AgentData;
                    readonly active_run: App.Actions.AgentRun.Data.AgentRunSummaryData | null;
                    readonly conversation_public_id: string | null;
                };
                export type ConnectChannelToolData = {
                    readonly name: string;
                    readonly avatar_emoji: string | null;
                };
                export type ConnectedChannelToolData = {
                    readonly tool: App.Actions.Conversation.Data.ChannelToolData;
                    readonly key: string;
                    readonly hook_url: string;
                    readonly webhook_url: string;
                };
                export type ContainerAgentChatData = {
                    readonly agent: App.Actions.Agent.Data.AgentData;
                    readonly conversation_public_id: string | null;
                    readonly unread_count: number;
                    readonly is_working: boolean;
                    readonly last_activity_at: string | null;
                };
                export type ConversationData = {
                    readonly public_id: string;
                    readonly kind: App.Enums.ConversationKind;
                    readonly title: string | null;
                    readonly visibility: App.Enums.ConversationVisibility | null;
                    readonly description: string | null;
                    readonly participants: App.Actions.Conversation.Data.ConversationParticipantData[];
                    readonly people_count: number;
                    readonly last_message: App.Actions.Conversation.Data.ConversationMessageData | null;
                    readonly unread_count: number;
                    readonly replies_start_agent: boolean;
                    readonly agents_start_on_tag: boolean;
                    readonly can_manage: boolean;
                    readonly viewer_is_creator: boolean;
                    readonly tool_count: number;
                    readonly agent_working: boolean;
                    readonly working_agents: App.Actions.Conversation.Data.ConversationWorkingAgentData[];
                    readonly notifications: App.Enums.ConversationNotifications;
                    readonly container: App.Actions.Container.Data.ContainerSummaryData | null;
                    readonly attached_task_count: number;
                    readonly updated_at: string;
                };
                export type ConversationHistoryData = {
                    readonly messages: App.Actions.Conversation.Data.ConversationHistoryMessageData[];
                    readonly has_more: boolean;
                };
                export type ConversationHistoryMessageData = {
                    readonly public_id: string;
                    readonly author: string;
                    readonly body: string;
                    readonly created_at: string;
                };
                export type ConversationMessageData = {
                    readonly public_id: string;
                    readonly conversation_public_id: string;
                    readonly author: App.Actions.Task.Data.TaskAssigneeData;
                    readonly is_mine: boolean;
                    readonly can_edit: boolean;
                    readonly is_tool: boolean;
                    readonly agent_owner_name: string | null;
                    readonly is_viewers_agent: boolean;
                    readonly kind: App.Enums.ConversationMessageKind;
                    readonly body: string;
                    readonly task: App.Actions.Task.Data.TaskSummaryData | null;
                    readonly approval: App.Actions.AgentApproval.Data.AgentApprovalData | null;
                    readonly reactions: App.Actions.Conversation.Data.ConversationMessageReactionData[];
                    readonly edited_at: string | null;
                    readonly created_at: string;
                };
                export type ConversationMessageReactionData = {
                    readonly emoji: string;
                    readonly count: number;
                    readonly reacted_by_viewer: boolean;
                    readonly names: string[];
                };
                export type ConversationParticipantData = {
                    readonly name: string;
                    readonly email: string;
                    readonly is_agent: boolean;
                    readonly agent_public_id: string | null;
                    readonly avatar_emoji: string | null;
                    readonly owner_name: string | null;
                    readonly is_viewers_agent: boolean;
                    readonly is_shared_agent: boolean;
                    readonly is_creator: boolean;
                };
                export type ConversationPersonData = {
                    readonly email: string;
                };
                export type ConversationThreadData = {
                    readonly conversation: App.Actions.Conversation.Data.ConversationData;
                    readonly messages: App.Actions.Conversation.Data.ConversationMessageData[];
                };
                export type ConversationWorkingAgentData = {
                    readonly agent_public_id: string;
                    readonly run_public_id: string | null;
                    readonly is_waiting: boolean;
                };
                export type DirectMessageData = {
                    readonly email: string | null;
                    readonly agent_public_id: string | null;
                };
                export type EditConversationMessageData = {
                    readonly body: string;
                };
                export type ListChatsData = {
                    readonly container_public_id: string | null;
                    readonly agent_public_id: string | null;
                };
                export type PostChannelHookMessageData = {
                    readonly text: string;
                };
                export type RenameChatData = {
                    readonly title: string;
                };
                export type ReplyToConversationData = {
                    readonly body: string;
                };
                export type SendAgentMessageData = {
                    readonly body: string;
                    readonly kind: App.Enums.ConversationMessageKind;
                    readonly task: string | null;
                };
                export type SetConversationNotificationsData = {
                    readonly notifications: App.Enums.ConversationNotifications;
                };
                export type StartChatData = {
                    readonly agent_public_id: string;
                    readonly title: string | null;
                    readonly body: string | null;
                    readonly task_public_ids: string[];
                    readonly container_public_id: string | null;
                };
                export type StartTasksChatData = {
                    readonly agent_public_id: string;
                    readonly body: string;
                    readonly title: string | null;
                    readonly task_public_ids: string[];
                    readonly container_public_ids: string[];
                };
                export type ToggleMessageReactionData = {
                    readonly emoji: string;
                };
                export type UpdateChatTasksData = {
                    readonly add: string[];
                    readonly remove: string[];
                };
            }
        }
        namespace CursorCloud {
            namespace Data {
                export type AddCursorCloudData = {
                    readonly api_key: string;
                    readonly shared: boolean;
                };
            }
        }
        namespace Dashboard {
            namespace Data {
                export type DashboardAssignedTaskData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly container_public_id: string;
                    readonly container_name: string;
                    readonly status_name: string;
                    readonly status_color: string;
                    readonly status_type: App.Enums.StatusType;
                    readonly due_date: string | null;
                    readonly time_estimate_minutes: number | null;
                };
                export type DashboardContainerTimeData = {
                    readonly container_public_id: string;
                    readonly container_name: string;
                    readonly total_minutes: number;
                    readonly share_percent: number;
                };
                export type DashboardStatsData = {
                    readonly assigned_tasks: App.Actions.Dashboard.Data.DashboardAssignedTaskData[];
                    readonly assigned_total: number;
                    readonly container_time_allocations: App.Actions.Dashboard.Data.DashboardContainerTimeData[];
                    readonly todos: App.Actions.Todo.Data.TodoData[];
                };
            }
        }
        namespace DeviceSignIn {
            namespace Data {
                export type ApproveDeviceSignInData = {
                    readonly user_code: string;
                };
                export type DeviceSignInRequestData = {
                    readonly user_code: string;
                    readonly device_name: string;
                };
                export type DeviceSignInStartedData = {
                    readonly device_code: string;
                    readonly user_code: string;
                    readonly verification_url: string;
                    readonly expires_at: string;
                    readonly poll_after_seconds: number;
                };
                export type DeviceSignInStatusData = {
                    readonly approved: boolean;
                    readonly token: string | null;
                };
                export type PollDeviceSignInData = {
                    readonly device_code: string;
                };
                export type StartDeviceSignInData = {
                    readonly device_name: string;
                };
            }
        }
        namespace Docs {
            namespace Data {
                export type DocPageData = {
                    readonly slug: string;
                    readonly title: string;
                    readonly description: string;
                    readonly summary: string;
                    readonly body: string;
                };
                export type DocPageSummaryData = {
                    readonly slug: string;
                    readonly title: string;
                    readonly summary: string;
                };
            }
        }
        namespace Export {
            namespace Data {
                export type ExportData = {
                    readonly id: string;
                    readonly scope: App.Enums.ExportScope;
                    readonly status: App.Enums.ExportStatus;
                    readonly size: number | null;
                    readonly counts: Record<string, number> | null;
                    readonly error: string | null;
                    readonly started_by: string;
                    readonly created_at: string;
                    readonly finished_at: string | null;
                    readonly expires_at: string | null;
                    readonly download_url: string | null;
                };
            }
        }
        namespace ForYou {
            namespace Data {
                export type ForYouCountsData = {
                    readonly inbox: number;
                    readonly inbox_new: number;
                    readonly later: number;
                    readonly todos: number;
                    readonly projects: App.Actions.ForYou.Data.ForYouProjectCountData[];
                    readonly next_reminder_at: string | null;
                };
                export type ForYouData = {
                    readonly groups: App.Actions.ForYou.Data.ForYouGroupData[];
                    readonly todos: App.Actions.Todo.Data.TodoData[];
                };
                export type ForYouGroupData = {
                    readonly key: string;
                    readonly task: App.Actions.Todo.Data.TodoTaskSummaryData | null;
                    readonly lines: App.Actions.Activity.Data.ActivityData[];
                    readonly unread_count: number;
                    readonly needs_you: boolean;
                    readonly result: App.Actions.Todo.Data.TodoCommentSummaryData | null;
                    readonly remind_at: string | null;
                    readonly updated_at: string;
                };
                export type ForYouProjectCountData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly count: number;
                };
                export type ListForYouData = {
                    readonly view: App.Enums.ForYouView;
                    readonly project: string | null;
                };
            }
        }
        namespace GitHub {
            namespace Data {
                export type GitHubAppData = {
                    readonly name: string;
                    readonly slug: string;
                    readonly bot_name: string;
                    readonly owner_login: string;
                    readonly html_url: string;
                    readonly install_url: string;
                    readonly installations:
                        | App.Actions.GitHub.Data.GitHubAppInstallationData[]
                        | null;
                    readonly key_unreadable: boolean;
                };
                export type GitHubAppInstallationData = {
                    readonly account: string;
                    readonly repository_selection: string;
                    readonly html_url: string | null;
                };
                export type GitHubAppManifestData = {
                    readonly url: string;
                    readonly manifest: string;
                };
                export type GitHubRepositoryData = {
                    readonly name: string;
                    readonly default_branch: string;
                    readonly private: boolean;
                };
                export type GitHubSettingsData = {
                    readonly has_token: boolean;
                    readonly token_login: string | null;
                    readonly token_verified_at: string | null;
                    readonly token_unreadable: boolean;
                };
                export type StartGitHubAppSetupData = {
                    readonly name: string;
                    readonly organization: string | null;
                };
                export type UpdateGitHubTokenData = {
                    readonly token: string;
                };
            }
        }
        namespace GitHubCiTrigger {
            namespace Data {
                export type CreateGitHubCiTriggerData = {
                    readonly repository_public_id: string;
                    readonly container_public_id: string;
                    readonly agent_public_id: string;
                    readonly branch: string | null;
                    readonly workflow_name: string | null;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                };
                export type CreatedGitHubCiTriggerData = {
                    readonly trigger: App.Actions.GitHubCiTrigger.Data.GitHubCiTriggerData;
                    readonly webhook_url: string;
                    readonly webhook_secret: string | null;
                };
                export type GitHubCiTriggerData = {
                    readonly public_id: string;
                    readonly repository_public_id: string;
                    readonly repository_name: string;
                    readonly container_public_id: string;
                    readonly container_name: string;
                    readonly agent_public_id: string;
                    readonly agent_name: string;
                    readonly agent_avatar_emoji: string | null;
                    readonly branch: string;
                    readonly workflow_name: string | null;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                    readonly webhook_url: string;
                    readonly has_webhook_secret: boolean;
                    readonly created_at: string;
                };
                export type GitHubCiTriggerEventData = {
                    readonly id: number;
                    readonly trigger_public_id: string;
                    readonly repository_name: string;
                    readonly github_workflow_run_id: number;
                    readonly workflow_name: string;
                    readonly branch: string;
                    readonly head_sha: string;
                    readonly html_url: string;
                    readonly outcome: App.Enums.GitHubCiTriggerOutcome;
                    readonly task_public_id: string | null;
                    readonly run_public_id: string | null;
                    readonly reason: string | null;
                    readonly created_at: string;
                };
                export type GitHubCiWebhookResultData = {
                    readonly ok: boolean;
                    readonly status: string;
                    readonly outcome: App.Enums.GitHubCiTriggerOutcome | null;
                    readonly task_public_id: string | null;
                    readonly run_public_id: string | null;
                    readonly reason: string | null;
                };
                export type UpdateGitHubCiTriggerData = {
                    readonly container_public_id: string;
                    readonly agent_public_id: string;
                    readonly branch: string | null;
                    readonly workflow_name: string | null;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                };
            }
        }
        namespace GitHubIssueTrigger {
            namespace Data {
                export type CreateGitHubIssueTriggerData = {
                    readonly repository_public_id: string;
                    readonly container_public_id: string;
                    readonly agent_public_id: string;
                    readonly label: string;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                };
                export type CreatedGitHubIssueTriggerData = {
                    readonly trigger: App.Actions.GitHubIssueTrigger.Data.GitHubIssueTriggerData;
                    readonly webhook_url: string;
                    readonly webhook_secret: string | null;
                };
                export type GitHubIssueTriggerAgentOptionData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly avatar_emoji: string | null;
                    readonly kind: App.Enums.AgentKind;
                };
                export type GitHubIssueTriggerData = {
                    readonly public_id: string;
                    readonly repository_public_id: string;
                    readonly repository_name: string;
                    readonly container_public_id: string;
                    readonly container_name: string;
                    readonly agent_public_id: string;
                    readonly agent_name: string;
                    readonly agent_avatar_emoji: string | null;
                    readonly label: string;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                    readonly webhook_url: string;
                    readonly has_webhook_secret: boolean;
                    readonly created_at: string;
                };
                export type GitHubIssueTriggerEventData = {
                    readonly id: number;
                    readonly trigger_public_id: string;
                    readonly repository_name: string;
                    readonly github_issue_number: number;
                    readonly github_issue_title: string;
                    readonly github_issue_url: string;
                    readonly label: string;
                    readonly outcome: App.Enums.GitHubIssueTriggerOutcome;
                    readonly task_public_id: string | null;
                    readonly run_public_id: string | null;
                    readonly reason: string | null;
                    readonly created_at: string;
                };
                export type GitHubIssueWebhookResultData = {
                    readonly ok: boolean;
                    readonly status: string;
                    readonly outcome: App.Enums.GitHubIssueTriggerOutcome | null;
                    readonly task_public_id: string | null;
                    readonly run_public_id: string | null;
                    readonly reason: string | null;
                };
                export type RepositoryWebhookSecretData = {
                    readonly repository_public_id: string;
                    readonly repository_name: string;
                    readonly webhook_url: string;
                    readonly webhook_secret: string;
                };
                export type UpdateGitHubIssueTriggerData = {
                    readonly container_public_id: string;
                    readonly agent_public_id: string;
                    readonly label: string;
                    readonly max_runs_per_hour: number;
                    readonly enabled: boolean;
                };
            }
        }
        namespace Greptile {
            namespace Data {
                export type GreptileSettingsData = {
                    readonly has_api_key: boolean;
                    readonly api_key_verified_at: string | null;
                    readonly api_key_unreadable: boolean;
                    readonly minimum_score: number;
                };
                export type SetGreptileMinimumScoreData = {
                    readonly minimum_score: number;
                };
                export type UpdateGreptileApiKeyData = {
                    readonly api_key: string;
                };
            }
        }
        namespace Instance {
            namespace Data {
                export type InstanceData = {
                    readonly name: string;
                    readonly protocol_version: number;
                    readonly api_version: number;
                    readonly min_desktop_version: string;
                };
            }
        }
        namespace MailSettings {
            namespace Data {
                export type StackMailSettingsData = {
                    readonly configured: boolean;
                    readonly is_usable: boolean;
                    readonly provider: App.Enums.MailProvider | null;
                    readonly from_address: string | null;
                    readonly from_name: string | null;
                    readonly host: string | null;
                    readonly port: number | null;
                    readonly scheme: string | null;
                    readonly username: string | null;
                    readonly has_secret: boolean;
                    readonly secret_unreadable: boolean;
                    readonly verified_at: string | null;
                    readonly shared_mailer_available: boolean;
                    readonly shared_daily_limit: number | null;
                    readonly shared_sent_today: number;
                };
                export type UpdateStackMailSettingsData = {
                    readonly provider: App.Enums.MailProvider;
                    readonly from_address: string;
                    readonly from_name: string | null;
                    readonly host: string | null;
                    readonly port: number | null;
                    readonly scheme: string | null;
                    readonly username: string | null;
                    readonly secret: string | null;
                };
            }
        }
        namespace McpConnection {
            namespace Data {
                export type ConnectedAppData = {
                    readonly id: string;
                    readonly name: string;
                    readonly connected_at: string;
                    readonly last_active_at: string;
                };
                export type McpConnectionSettingsData = {
                    readonly server_url: string;
                    readonly connected_apps: App.Actions.McpConnection.Data.ConnectedAppData[];
                    readonly api_tokens: App.Actions.ApiToken.Data.ApiTokenData[];
                };
                export type OAuthConsentData = {
                    readonly client_name: string;
                    readonly redirect_host: string | null;
                    readonly client_id: string;
                    readonly auth_token: string;
                    readonly state: string | null;
                    readonly csrf_token: string;
                };
            }
        }
        namespace Navigation {
            namespace Data {
                export type NavigationData = {
                    readonly containers: App.Actions.Container.Data.SidebarContainerData[];
                    readonly status_sets: App.Actions.Navigation.Data.NavigationStatusSetData[];
                };
                export type NavigationStatusData = {
                    readonly key: string;
                    readonly color: string | null;
                };
                export type NavigationStatusSetData = {
                    readonly key: string;
                    readonly name: string;
                    readonly statuses: App.Actions.Navigation.Data.NavigationStatusData[];
                };
            }
        }
        namespace NotificationSettings {
            namespace Data {
                export type NotificationSettingsData = {
                    readonly email_assigned: boolean;
                    readonly email_mentioned: boolean;
                    readonly email_replied: boolean;
                    readonly email_agent_waiting: boolean;
                    readonly email_mode: App.Enums.EmailNotificationMode;
                    readonly digest_hour: number;
                    readonly digest_timezone: string;
                    readonly email_available: boolean;
                };
                export type UpdateNotificationSettingsData = {
                    readonly email_assigned: boolean | null;
                    readonly email_mentioned: boolean | null;
                    readonly email_replied: boolean | null;
                    readonly email_agent_waiting: boolean | null;
                    readonly email_mode: App.Enums.EmailNotificationMode | null;
                    readonly digest_hour: number | null;
                    readonly digest_timezone: string | null;
                };
            }
        }
        namespace PersonalityPreset {
            namespace Data {
                export type PersonalityPresetData = {
                    readonly public_id: string | null;
                    readonly name: string;
                    readonly instructions: string;
                };
                export type PersonalityPresetsData = {
                    readonly built_in: App.Actions.PersonalityPreset.Data.PersonalityPresetData[];
                    readonly workspace: App.Actions.PersonalityPreset.Data.PersonalityPresetData[];
                };
                export type SavePersonalityPresetData = {
                    readonly name: string;
                    readonly instructions: string;
                };
            }
        }
        namespace ProjectFile {
            namespace Data {
                export type AttachProjectFileData = {
                    readonly task_public_id: string | null;
                    readonly comment_public_id: string | null;
                };
                export type ListProjectFilesData = {
                    readonly name: string | null;
                    readonly attached_to_tasks: boolean;
                };
                export type ProjectFileChunkData = {
                    readonly number: number;
                    readonly heading: string | null;
                    readonly content: string;
                };
                export type ProjectFileData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly container_public_id: string;
                    readonly container_name: string;
                    readonly status: App.Enums.ProjectFileStatus;
                    readonly reader: App.Enums.ProjectFileReader | null;
                    readonly unreadable_reason: string | null;
                    readonly summary: string | null;
                    readonly summary_first_line: string | null;
                    readonly mime_type: string | null;
                    readonly size: number;
                    readonly version_number: number;
                    readonly uploaded_by: App.Actions.Task.Data.TaskAssigneeData | null;
                    readonly requested_by: App.Actions.Task.Data.TaskAssigneeData | null;
                    readonly task_public_id: string | null;
                    readonly task_title: string | null;
                    readonly comment_public_id: string | null;
                    readonly created_at: string;
                    readonly updated_at: string;
                    readonly preview: App.Enums.ProjectFilePreview | null;
                    readonly preview_url: string | null;
                    readonly can_delete: boolean;
                };
                export type ProjectFileDetailData = {
                    readonly file: App.Actions.ProjectFile.Data.ProjectFileData;
                    readonly versions: App.Actions.ProjectFile.Data.ProjectFileVersionData[];
                    readonly chunk_count: number;
                };
                export type ProjectFileLinkData = {
                    readonly url: string;
                    readonly expires_at: string;
                    readonly expires_in_minutes: number;
                };
                export type ProjectFileSearchHitData = {
                    readonly file_public_id: string;
                    readonly file_name: string;
                    readonly container_public_id: string;
                    readonly chunk: number;
                    readonly heading: string | null;
                    readonly context: string;
                    readonly snippet: string;
                };
                export type ProjectFileTextData = {
                    readonly file_public_id: string;
                    readonly name: string;
                    readonly status: App.Enums.ProjectFileStatus;
                    readonly chunk_count: number;
                    readonly from_chunk: number | null;
                    readonly to_chunk: number | null;
                    readonly has_more: boolean;
                    readonly chunks: App.Actions.ProjectFile.Data.ProjectFileChunkData[];
                };
                export type ProjectFileVersionData = {
                    readonly number: number;
                    readonly mime_type: string;
                    readonly size: number;
                    readonly uploaded_by_name: string | null;
                    readonly created_at: string;
                    readonly is_current: boolean;
                };
                export type ReadProjectFileData = {
                    readonly from_chunk: number | null;
                    readonly to_chunk: number | null;
                };
                export type RenameProjectFileData = {
                    readonly name: string;
                };
                export type SearchProjectFilesData = {
                    readonly query: string;
                    readonly container_public_id: string | null;
                };
            }
        }
        namespace ProjectNote {
            namespace Data {
                export type CreateProjectNoteData = {
                    readonly body: string;
                    readonly pinned: boolean;
                };
                export type PinProjectNoteData = {
                    readonly pinned: boolean;
                };
                export type ProjectNoteBoardData = {
                    readonly pinned: App.Actions.ProjectNote.Data.ProjectNoteData[];
                    readonly latest: App.Actions.ProjectNote.Data.ProjectNoteData[];
                    readonly has_older: boolean;
                };
                export type ProjectNoteData = {
                    readonly public_id: string;
                    readonly body: string;
                    readonly author: App.Actions.Task.Data.TaskAssigneeData;
                    readonly is_pinned: boolean;
                    readonly created_at: string;
                    readonly edited_at: string | null;
                    readonly can_edit: boolean;
                    readonly can_delete: boolean;
                    readonly can_pin: boolean;
                    readonly reactions: App.Actions.Shared.Data.ReactionSummaryData[];
                };
                export type UpdateProjectNoteData = {
                    readonly body: string;
                };
            }
        }
        namespace PullRequest {
            namespace Data {
                export type AttachPullRequestData = {
                    readonly url: string;
                };
                export type TaskPullRequestCheckData = {
                    readonly name: string;
                    readonly state: App.Enums.PullRequestChecksState;
                    readonly url: string | null;
                };
                export type TaskPullRequestData = {
                    readonly public_id: string;
                    readonly url: string;
                    readonly owner: string;
                    readonly repo: string;
                    readonly number: number;
                    readonly title: string | null;
                    readonly status_available: boolean;
                    readonly state: App.Enums.PullRequestState | null;
                    readonly review_decision: App.Enums.PullRequestReviewDecision | null;
                    readonly checks_state: App.Enums.PullRequestChecksState | null;
                    readonly checks: App.Actions.PullRequest.Data.TaskPullRequestCheckData[];
                    readonly head_branch: string | null;
                    readonly author_login: string | null;
                    readonly repository_public_id: string | null;
                    readonly attached_by_name: string | null;
                    readonly last_synced_at: string | null;
                    readonly created_at: string;
                    readonly greptile_review: App.Actions.PullRequest.Data.TaskPullRequestGreptileReviewData | null;
                    readonly greptile_available: boolean;
                };
                export type TaskPullRequestGreptileReviewData = {
                    readonly status: App.Enums.GreptileReviewStatus | null;
                    readonly skip_reason: string | null;
                    readonly failure_reason: string | null;
                    readonly confidence_score: number | null;
                    readonly minimum_score: number;
                    readonly verdict: App.Enums.PullRequestReviewDecision | null;
                    readonly risk_level: App.Enums.GreptileRiskLevel | null;
                    readonly findings_count: number | null;
                    readonly blocking_findings_count: number | null;
                    readonly synced_at: string;
                };
            }
        }
        namespace Repository {
            namespace Data {
                export type ContainerRepositoryData = {
                    readonly repository: App.Actions.Repository.Data.RepositoryOptionData | null;
                    readonly repositories: App.Actions.Repository.Data.RepositoryOptionData[];
                };
                export type LinkContainerRepositoryData = {
                    readonly repository_public_id: string;
                };
                export type RepositoryContainerData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly type: App.Enums.ContainerType;
                };
                export type RepositoryData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly remote_url: string;
                    readonly custom_remote_url: string | null;
                    readonly default_branch: string;
                    readonly setup_commands: string[];
                    readonly test_commands: string[];
                    readonly containers: App.Actions.Repository.Data.RepositoryContainerData[];
                    readonly created_at: string;
                };
                export type RepositoryOptionData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly default_branch: string;
                };
                export type UpsertRepositoryData = {
                    readonly name: string;
                    readonly remote_url: string | null;
                    readonly default_branch: string | null;
                    readonly setup_commands: string[];
                    readonly test_commands: string[];
                };
            }
        }
        namespace Routine {
            namespace Data {
                export type CreateRoutineData = {
                    readonly agent_public_id: string;
                    readonly name: string;
                    readonly instructions: string;
                    readonly schedule: App.Actions.Routine.Data.RoutineScheduleData;
                    readonly container_public_id: string | null;
                    readonly skill_names: string[];
                    readonly permissions: App.Actions.Routine.Data.RoutinePermissionsData | null;
                    readonly delivery: App.Actions.Routine.Data.RoutineDeliveryData | null;
                    readonly allowed_recipients: string[] | null;
                };
                export type RoutineAgentData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly avatar_emoji: string | null;
                    readonly is_deleted: boolean;
                };
                export type RoutineChangeData = {
                    readonly change: App.Enums.RoutineChangeKind;
                    readonly by_name: string | null;
                    readonly fields: string[] | null;
                    readonly reason: string | null;
                    readonly at: string;
                    readonly do_it: App.Enums.RoutineAction[] | null;
                    readonly proposed_by: App.Actions.Routine.Data.RoutineCreatorData | null;
                };
                export type RoutineCreatorData = {
                    readonly agent_name: string;
                    readonly conversation_public_id: string | null;
                    readonly task_public_id: string | null;
                };
                export type RoutineData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly instructions: string;
                    readonly status: App.Enums.RoutineStatus;
                    readonly paused_reason: string | null;
                    readonly agent: App.Actions.Routine.Data.RoutineAgentData;
                    readonly owner_name: string | null;
                    readonly is_own: boolean;
                    readonly scope: App.Actions.Routine.Data.RoutineScopeData | null;
                    readonly schedule: App.Actions.Routine.Data.RoutineScheduleData;
                    readonly schedule_description: string;
                    readonly skill_names: string[];
                    readonly permissions: App.Actions.Routine.Data.RoutinePermissionsData;
                    readonly allowed_recipients: string[] | null;
                    readonly delivery: App.Actions.Routine.Data.RoutineDeliveryData;
                    readonly delivery_target_name: string | null;
                    readonly inbox_conversation_public_id: string | null;
                    readonly next_run_at: string | null;
                    readonly last_run_at: string | null;
                    readonly last_run_status: App.Enums.AgentRunStatus | null;
                    readonly failure_count: number;
                    readonly can_edit: boolean;
                    readonly can_manage: boolean;
                    readonly created_at: string;
                    readonly created_by: App.Actions.Routine.Data.RoutineCreatorData | null;
                };
                export type RoutineDeliveryData = {
                    readonly kind: App.Enums.RoutineDeliveryKind;
                    readonly conversation: string | null;
                    readonly task: string | null;
                    readonly addresses: string[] | null;
                };
                export type RoutineDetailsData = {
                    readonly routine: App.Actions.Routine.Data.RoutineData;
                    readonly changes: App.Actions.Routine.Data.RoutineChangeData[];
                };
                export type RoutineEmailData = {
                    readonly public_id: string;
                    readonly source: App.Enums.RoutineEmailSource;
                    readonly to: string[];
                    readonly subject: string;
                    readonly status: App.Enums.RoutineEmailState;
                    readonly body: string | null;
                    readonly error: string | null;
                    readonly sent_at: string | null;
                    readonly created_at: string;
                };
                export type RoutinePermissionsData = {
                    readonly comment: App.Enums.RoutinePermission;
                    readonly tasks: App.Enums.RoutinePermission;
                    readonly statuses: App.Enums.RoutinePermission;
                    readonly chat: App.Enums.RoutinePermission;
                    readonly email: App.Enums.RoutinePermission;
                    readonly files: App.Enums.RoutinePermission;
                };
                export type RoutineRunData = {
                    readonly kind: App.Enums.RoutineHistoryKind;
                    readonly at: string;
                    readonly run_public_id: string | null;
                    readonly status: App.Enums.AgentRunStatus | null;
                    readonly finished_at: string | null;
                    readonly answer: string | null;
                    readonly error_code: string | null;
                    readonly cost_usd: number | null;
                    readonly conversation_public_id: string | null;
                    readonly task_public_id: string | null;
                    readonly miss_reason: App.Enums.RoutineMissReason | null;
                    readonly emails: App.Actions.Routine.Data.RoutineEmailData[];
                    readonly email_count: number;
                };
                export type RoutineRunPageData = {
                    readonly runs: App.Actions.Routine.Data.RoutineRunData[];
                    readonly page: number;
                    readonly has_more: boolean;
                };
                export type RoutineScheduleData = {
                    readonly frequency: App.Enums.RoutineFrequency;
                    readonly timezone: string;
                    readonly time: string | null;
                    readonly interval: number | null;
                    readonly days: number[] | null;
                    readonly day_of_month: number | null;
                };
                export type RoutineScopeData = {
                    readonly public_id: string;
                    readonly name: string;
                };
                export type RoutineSettingsData = {
                    readonly enabled: boolean;
                    readonly can_change: boolean;
                    readonly email_available: boolean;
                    readonly max_active_per_person: number;
                    readonly max_active_per_stack: number;
                };
                export type RoutineTemplateData = {
                    readonly key: App.Enums.RoutineTemplate;
                    readonly name: string;
                    readonly description: string;
                    readonly instructions: string;
                    readonly skill_names: string[];
                    readonly frequency: App.Enums.RoutineFrequency;
                    readonly time: string;
                    readonly days: number[];
                    readonly schedule_description: string;
                    readonly delivery_kind: App.Enums.RoutineDeliveryKind;
                    readonly permissions: App.Actions.Routine.Data.RoutinePermissionsData;
                };
                export type SetRoutinesEnabledData = {
                    readonly enabled: boolean;
                };
                export type UpdateRoutineData = {
                    readonly agent_public_id: string;
                    readonly name: string;
                    readonly instructions: string;
                    readonly schedule: App.Actions.Routine.Data.RoutineScheduleData;
                    readonly container_public_id: string | null;
                    readonly skill_names: string[];
                    readonly permissions: App.Actions.Routine.Data.RoutinePermissionsData | null;
                    readonly delivery: App.Actions.Routine.Data.RoutineDeliveryData | null;
                    readonly allowed_recipients: string[] | null;
                };
            }
        }
        namespace Search {
            namespace Data {
                export type SearchHitData = {
                    readonly type: App.Enums.SearchHitType;
                    readonly public_id: string;
                    readonly title: string;
                    readonly subtitle: string | null;
                    readonly task_public_id: string | null;
                    readonly container_public_id: string | null;
                    readonly is_completed: boolean | null;
                    readonly snippet: string | null;
                };
                export type SearchQueryData = {
                    readonly q: string | null;
                };
                export type SearchResultsData = {
                    readonly tasks: App.Actions.Search.Data.SearchHitData[];
                    readonly containers: App.Actions.Search.Data.SearchHitData[];
                    readonly comments: App.Actions.Search.Data.SearchHitData[];
                    readonly notes: App.Actions.Search.Data.SearchHitData[];
                    readonly todos: App.Actions.Search.Data.SearchHitData[];
                };
                export type SearchTasksQueryData = {
                    readonly q: string | null;
                    readonly container: string | null;
                };
            }
        }
        namespace Shared {
            namespace Data {
                export type ReactionSummaryData = {
                    readonly emoji: App.Enums.ReactionEmoji;
                    readonly count: number;
                    readonly reacted_by_me: boolean;
                };
                export type ToggleReactionData = {
                    readonly emoji: App.Enums.ReactionEmoji;
                };
            }
        }
        namespace Skill {
            namespace Data {
                export type AgentSkillsData = {
                    readonly own: App.Actions.Skill.Data.SkillData[];
                    readonly workspace: string[];
                    readonly projects: App.Actions.Skill.Data.ProjectSkillNamesData[];
                };
                export type ImportSkillData = {
                    readonly skill_md: string | null;
                    readonly url: string | null;
                };
                export type ImportedSkillData = {
                    readonly skill: App.Actions.Skill.Data.SaveSkillData;
                    readonly skipped_files: string[];
                };
                export type ProjectSkillNamesData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly names: string[];
                };
                export type SaveSkillData = {
                    readonly name: string;
                    readonly description: string;
                    readonly instructions: string;
                    readonly files: {
                        path: string;
                        content: string | null;
                    }[];
                };
                export type SkillData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly description: string;
                    readonly instructions: string;
                    readonly files: {
                        path: string;
                        content: string;
                    }[];
                    readonly level: App.Enums.SkillLevel;
                    readonly project: string | null;
                    readonly agent: string | null;
                    readonly creator: App.Actions.Task.Data.TaskAssigneeData | null;
                    readonly can_edit: boolean;
                };
            }
        }
        namespace SprintSeries {
            namespace Data {
                export type CarryOverSprintTasksData = {
                    readonly source_sprint_public_id: string;
                    readonly target_sprint_public_id: string;
                    readonly include_done: boolean | null;
                };
                export type CarryOverSprintTasksResultData = {
                    readonly job_id: string;
                    readonly queued_at: string;
                };
                export type CreateNextSprintInSeriesData = {
                    readonly name: string | null;
                };
                export type CreateSprintSeriesData = {
                    readonly name: string;
                    readonly status_set_key: string;
                    readonly start_date: string;
                    readonly length_days: number | null;
                    readonly first_sprint_name: string | null;
                };
                export type SprintSeriesContainerData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly is_backlog: boolean;
                    readonly start_date: string | null;
                    readonly end_date: string | null;
                    readonly is_ended: boolean;
                    readonly task_count: number;
                    readonly can_open: boolean;
                };
                export type SprintSeriesData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly status_set: App.Actions.StatusSet.Data.StatusSetData;
                    readonly length_days: number;
                    readonly backlog_container: App.Actions.Container.Data.ContainerSummaryData | null;
                    readonly current_sprint: App.Actions.Container.Data.ContainerSummaryData | null;
                    readonly upcoming_sprint: App.Actions.Container.Data.ContainerSummaryData | null;
                    readonly latest_sprint: App.Actions.Container.Data.ContainerSummaryData | null;
                    readonly needs_next_sprint: boolean;
                    readonly created_at: string;
                };
                export type SprintSeriesSummaryData = {
                    readonly public_id: string;
                    readonly name: string;
                };
                export type UpdateSprintSeriesData = {
                    readonly name: string;
                    readonly length_days?: number;
                    readonly status_set_key?: string;
                };
            }
        }
        namespace Stack {
            namespace Data {
                export type ChangeStackUserRoleData = {
                    readonly email: string;
                    readonly stack_role: App.Enums.StackRole;
                };
                export type CreateStackData = {
                    readonly stack_name: string;
                };
                export type CreateStackResultData = {
                    readonly stack: App.Actions.Stack.Data.StackData;
                    readonly default_container: App.Actions.Container.Data.ContainerData;
                    readonly user: App.Actions.User.Data.UserData;
                };
                export type InviteStackUserData = {
                    readonly email: string;
                    readonly stack_role: App.Enums.StackRole;
                };
                export type RegisterStackData = {
                    readonly stack_name: string;
                    readonly name: string;
                    readonly email: string;
                    readonly password: string;
                };
                export type RegisterStackResultData = {
                    readonly token: string;
                    readonly user: App.Actions.User.Data.UserData;
                    readonly stack: App.Actions.Stack.Data.StackData;
                    readonly default_container: App.Actions.Container.Data.ContainerData;
                };
                export type RegisterUserData = {
                    readonly name: string;
                    readonly email: string;
                    readonly password: string;
                };
                export type RegisterUserResultData = {
                    readonly token: string;
                    readonly user: App.Actions.User.Data.UserData;
                };
                export type RemoveStackUserData = {
                    readonly email: string;
                };
                export type StackData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly created_at: string;
                };
                export type StackInviteData = {
                    readonly id: number;
                    readonly email: string;
                    readonly stack_role: App.Enums.StackRole;
                    readonly stack: App.Actions.Stack.Data.StackData;
                    readonly invited_by_name: string;
                    readonly expires_at: string;
                    readonly accepted_at: string | null;
                };
                export type StackUserData = {
                    readonly name: string;
                    readonly email: string;
                    readonly stack_role: App.Enums.StackRole;
                };
            }
        }
        namespace Standup {
            namespace Data {
                export type StandupDashboardData = {
                    readonly enabled: boolean;
                    readonly can_run: boolean;
                    readonly has_api_key: boolean;
                    readonly can_manage_settings: boolean;
                    readonly last_ran_at: string | null;
                    readonly pending: App.Actions.Standup.Data.StandupNoteData | null;
                    readonly notes: App.Actions.Standup.Data.StandupNoteData[];
                };
                export type StandupNoteData = {
                    readonly public_id: string;
                    readonly status: App.Enums.StandupNoteStatus;
                    readonly period_start: string;
                    readonly ran_at: string | null;
                    readonly pointers: App.Actions.Standup.Data.StandupPointerData[];
                    readonly error_message: string | null;
                };
                export type StandupPointerData = {
                    readonly title: string;
                    readonly detail: string;
                };
            }
        }
        namespace StatusSet {
            namespace Data {
                export type ReorderStatusesData = {
                    readonly open: string[];
                    readonly active: string[];
                    readonly closed: string[];
                    readonly done: string[];
                };
                export type StatusData = {
                    readonly key: string;
                    readonly name: string;
                    readonly color: string | null;
                    readonly sort_order: number;
                    readonly type: App.Enums.StatusType;
                };
                export type StatusSetData = {
                    readonly key: string;
                    readonly name: string;
                    readonly statuses: App.Actions.StatusSet.Data.StatusData[];
                    readonly containers: App.Actions.Container.Data.ContainerSummaryData[];
                };
                export type UpsertStatusData = {
                    readonly name: string;
                    readonly color: string | null;
                    readonly sort_order: number;
                    readonly type: App.Enums.StatusType;
                    readonly key: string | null;
                };
                export type UpsertStatusSetData = {
                    readonly name: string;
                    readonly key: string | null;
                };
            }
        }
        namespace Tag {
            namespace Data {
                export type CreateTagData = {
                    readonly name: string;
                    readonly color: App.Enums.TagColor;
                };
                export type SyncTaskTagsData = {
                    readonly container_public_id: string;
                    readonly tag_public_ids: string[];
                };
                export type TagData = {
                    readonly public_id: string;
                    readonly name: string;
                    readonly color: App.Enums.TagColor;
                    readonly scope: App.Enums.TagScope;
                    readonly container_public_id: string | null;
                    readonly stack_public_id: string;
                };
                export type UpdateTagData = {
                    readonly name: string;
                    readonly color: App.Enums.TagColor;
                };
            }
        }
        namespace Task {
            namespace Data {
                export type AttachTaskToContainerData = {
                    readonly container_public_id: string;
                    readonly status_key: string | null;
                };
                export type BulkDeleteTasksData = {
                    readonly container_public_id: string;
                    readonly task_public_ids: string[];
                };
                export type BulkTasksResultData = {
                    readonly changed: number;
                };
                export type BulkUpdateTasksData = {
                    readonly container_public_id: string;
                    readonly task_public_ids: string[];
                    readonly change: App.Enums.BulkTaskChange;
                    readonly status_key?: string;
                    readonly type?: App.Enums.TaskType;
                    readonly add_assignee_emails?: string[];
                    readonly remove_assignee_emails?: string[];
                    readonly due_date?: string | null;
                    readonly priority?: App.Enums.TaskPriority | null;
                    readonly add_tag_public_ids?: string[];
                    readonly remove_tag_public_ids?: string[];
                    readonly points?: number | null;
                    readonly target_container_public_id?: string;
                };
                export type ChangeTaskSecondaryStatusData = {
                    readonly status_key: string;
                };
                export type ChangeTaskStatusData = {
                    readonly status_key: string;
                    readonly sync_subtasks: boolean | null;
                };
                export type ChangeTaskTypeData = {
                    readonly type: App.Enums.TaskType;
                };
                export type ContainerTaskData = {
                    readonly public_id: string;
                    readonly is_main_container: boolean;
                    readonly type: App.Enums.TaskType;
                    readonly title: string;
                    readonly description: string | null;
                    readonly due_date: string | null;
                    readonly time_estimate_minutes: number | null;
                    readonly sprint_points: number | null;
                    readonly priority: App.Enums.TaskPriority | null;
                    readonly roi: App.Enums.TaskRoi | null;
                    readonly sort_order: number;
                    readonly main_container: App.Actions.Container.Data.ContainerSummaryData;
                    readonly main_status: App.Actions.StatusSet.Data.StatusData;
                    readonly viewed_container: App.Actions.Container.Data.ContainerSummaryData;
                    readonly viewed_status: App.Actions.StatusSet.Data.StatusData;
                    readonly team: App.Actions.Team.Data.TeamData | null;
                    readonly assignees: App.Actions.Task.Data.TaskAssigneeData[];
                    readonly is_agent_working: boolean;
                    readonly stakeholders: App.Actions.User.Data.UserData[];
                    readonly secondary_placements: App.Actions.Task.Data.TaskContainerPlacementData[];
                    readonly tags: App.Actions.Tag.Data.TagData[];
                    readonly is_subtask: boolean;
                    readonly parent: App.Actions.Task.Data.TaskSummaryData | null;
                    readonly comments_count: number;
                    readonly subtasks_count: number;
                    readonly created_at: string;
                    readonly updated_at: string;
                };
                export type CreateSubtaskData = {
                    readonly type: App.Enums.TaskType;
                    readonly title: string;
                    readonly description: string | null;
                    readonly due_date: string | null;
                    readonly status_key: string | null;
                    readonly time_estimate_minutes: number | null;
                    readonly sprint_points: number | null;
                    readonly priority: App.Enums.TaskPriority | null;
                    readonly roi: App.Enums.TaskRoi | null;
                    readonly team_key: string | null;
                    readonly assignee_emails: string[] | null;
                    readonly stakeholder_emails: string[] | null;
                };
                export type CreateTaskData = {
                    readonly container_public_id: string;
                    readonly type: App.Enums.TaskType;
                    readonly title: string;
                    readonly description: string | null;
                    readonly due_date: string | null;
                    readonly status_key: string | null;
                    readonly time_estimate_minutes: number | null;
                    readonly sprint_points: number | null;
                    readonly priority: App.Enums.TaskPriority | null;
                    readonly roi: App.Enums.TaskRoi | null;
                    readonly team_key: string | null;
                    readonly assignee_emails: string[] | null;
                    readonly stakeholder_emails: string[] | null;
                    readonly tag_public_ids: string[] | null;
                };
                export type MoveSubtaskToParentData = {
                    readonly parent_task_public_id: string;
                };
                export type MoveTaskToContainerData = {
                    readonly container_public_id: string;
                };
                export type PromoteBacklogTaskData = {
                    readonly target: App.Enums.PromoteBacklogTarget;
                    readonly confirm_create_upcoming: boolean;
                };
                export type PromoteBacklogTaskResultData = {
                    readonly task: App.Actions.Task.Data.TaskData | null;
                    readonly should_prompt_create_upcoming_sprint: boolean;
                    readonly prompt_message: string | null;
                    readonly target_sprint: App.Actions.Container.Data.ContainerSummaryData | null;
                };
                export type ReorderSubtaskData = {
                    readonly position: number | null;
                    readonly after_public_id?: string | null;
                };
                export type ReorderTaskData = {
                    readonly position: number | null;
                    readonly status_key: string | null;
                    readonly after_public_id?: string | null;
                };
                export type ReorderTaskSecondaryPlacementData = {
                    readonly position: number | null;
                    readonly status_key: string | null;
                    readonly after_public_id?: string | null;
                };
                export type StatusSummaryData = {
                    readonly status_key: string;
                    readonly sprint_points_total: number;
                    readonly time_estimate_minutes_total: number;
                    readonly time_estimate_days_total: number;
                    readonly time_estimate_hours_total: number;
                    readonly time_estimate_label: string;
                };
                export type SyncTaskAssigneesData = {
                    readonly container_public_id: string;
                    readonly assignee_emails: string[];
                    readonly plan_first: boolean | null;
                };
                export type TaskActivityLogData = {
                    readonly id: number;
                    readonly event: App.Enums.TaskActivityEvent;
                    readonly user: App.Actions.User.Data.UserData | null;
                    readonly on_behalf_of: App.Actions.User.Data.UserData | null;
                    readonly from_status_key: string | null;
                    readonly from_status_name: string | null;
                    readonly from_status_type: string | null;
                    readonly to_status_key: string | null;
                    readonly to_status_name: string | null;
                    readonly to_status_type: string | null;
                    readonly from_container_public_id: string | null;
                    readonly to_container_public_id: string | null;
                    readonly created_at: string;
                };
                export type TaskAssigneeData = {
                    readonly name: string;
                    readonly email: string;
                    readonly is_agent: boolean;
                    readonly avatar_emoji: string | null;
                };
                export type TaskContainerPlacementData = {
                    readonly container: App.Actions.Container.Data.ContainerSummaryData;
                    readonly status: App.Actions.StatusSet.Data.StatusData;
                    readonly sort_order: number;
                    readonly created_at: string;
                    readonly updated_at: string;
                };
                export type TaskData = {
                    readonly public_id: string;
                    readonly type: App.Enums.TaskType;
                    readonly title: string;
                    readonly description: string | null;
                    readonly due_date: string | null;
                    readonly time_estimate_minutes: number | null;
                    readonly sprint_points: number | null;
                    readonly priority: App.Enums.TaskPriority | null;
                    readonly roi: App.Enums.TaskRoi | null;
                    readonly sort_order: number;
                    readonly status: App.Actions.StatusSet.Data.StatusData;
                    readonly main_container: App.Actions.Container.Data.ContainerSummaryData;
                    readonly main_status: App.Actions.StatusSet.Data.StatusData;
                    readonly team: App.Actions.Team.Data.TeamData | null;
                    readonly assignees: App.Actions.Task.Data.TaskAssigneeData[];
                    readonly is_agent_working: boolean;
                    readonly stakeholders: App.Actions.User.Data.UserData[];
                    readonly secondary_placements: App.Actions.Task.Data.TaskContainerPlacementData[];
                    readonly tags: App.Actions.Tag.Data.TagData[];
                    readonly is_subtask: boolean;
                    readonly subtasks_count: number;
                    readonly parent: App.Actions.Task.Data.TaskSummaryData | null;
                    readonly source_message: App.Actions.Task.Data.TaskSourceMessageData | null;
                    readonly created_at: string;
                    readonly updated_at: string;
                };
                export type TaskSourceMessageData = {
                    readonly conversation_public_id: string;
                    readonly message_public_id: string;
                    readonly conversation_title: string | null;
                    readonly conversation_kind: App.Enums.ConversationKind;
                };
                export type TaskSummaryData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly status: App.Actions.StatusSet.Data.StatusData;
                };
                export type UpdateTaskData = {
                    readonly container_public_id?: string;
                    readonly type?: App.Enums.TaskType;
                    readonly title?: string;
                    readonly description?: string | null;
                    readonly due_date?: string | null;
                    readonly status_key?: string | null;
                    readonly time_estimate_minutes?: number | null;
                    readonly sprint_points?: number | null;
                    readonly priority?: App.Enums.TaskPriority | null;
                    readonly roi?: App.Enums.TaskRoi | null;
                    readonly team_key?: string | null;
                    readonly assignee_emails?: string[] | null;
                    readonly stakeholder_emails?: string[] | null;
                };
            }
        }
        namespace TaskComment {
            namespace Data {
                export type CreateTaskCommentData = {
                    readonly body: string;
                    readonly parent_public_id: string | null;
                    readonly mentioned_user_emails: string[] | null;
                };
                export type TaskCommentAuthorData = {
                    readonly name: string;
                    readonly email: string;
                    readonly avatar_emoji: string | null;
                };
                export type TaskCommentData = {
                    readonly public_id: string;
                    readonly body: string;
                    readonly author: App.Actions.TaskComment.Data.TaskCommentAuthorData;
                    readonly parent_public_id: string | null;
                    readonly edited_at: string | null;
                    readonly created_at: string;
                    readonly mentions: App.Actions.TaskComment.Data.TaskCommentMentionData[];
                    readonly reactions: App.Actions.Shared.Data.ReactionSummaryData[];
                    readonly replies: App.Actions.TaskComment.Data.TaskCommentData[];
                    readonly replies_count: number;
                    readonly agent_kind: App.Enums.TaskCommentAgentKind | null;
                };
                export type TaskCommentMentionData = {
                    readonly name: string;
                    readonly email: string;
                };
                export type UpdateTaskCommentData = {
                    readonly body: string;
                    readonly mentioned_user_emails: string[] | null;
                };
            }
        }
        namespace Team {
            namespace Data {
                export type TeamData = {
                    readonly key: string;
                    readonly name: string;
                };
                export type UpsertTeamData = {
                    readonly name: string;
                    readonly key: string | null;
                };
            }
        }
        namespace Todo {
            namespace Data {
                export type CreateTodoData = {
                    readonly title: string | null;
                    readonly description: string | null;
                    readonly deadline: string | null;
                    readonly todo_date: string | null;
                    readonly remind_at: string | null;
                    readonly task_public_id: string | null;
                };
                export type CreateTodoFromCommentData = {
                    readonly title: string | null;
                    readonly description: string | null;
                    readonly deadline: string | null;
                    readonly todo_date: string | null;
                    readonly remind_at: string | null;
                };
                export type CreateTodoFromMessageData = {
                    readonly title: string | null;
                    readonly description: string | null;
                    readonly remind_at: string | null;
                };
                export type ListTodosData = {
                    readonly include_completed: boolean;
                    readonly include_snoozed: boolean;
                    readonly only_snoozed: boolean;
                    readonly sort: App.Enums.TodoSort;
                };
                export type NextTodoData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly task: App.Actions.Todo.Data.TodoTaskSummaryData | null;
                };
                export type TodoCommentSummaryData = {
                    readonly public_id: string;
                    readonly body_excerpt: string;
                    readonly is_deleted: boolean;
                    readonly body: string;
                    readonly author_name: string | null;
                    readonly author_is_agent: boolean;
                    readonly run_failed: boolean;
                    readonly review_verdict: App.Enums.PullRequestReviewDecision | null;
                    readonly pull_request_url: string | null;
                };
                export type TodoCountsData = {
                    readonly active: number;
                    readonly upcoming: number;
                };
                export type TodoData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly description: string | null;
                    readonly deadline: string | null;
                    readonly todo_date: string | null;
                    readonly remind_at: string | null;
                    readonly completed_at: string | null;
                    readonly is_completed: boolean;
                    readonly is_snoozed: boolean;
                    readonly task: App.Actions.Todo.Data.TodoTaskSummaryData | null;
                    readonly comment: App.Actions.Todo.Data.TodoCommentSummaryData | null;
                    readonly message: App.Actions.Todo.Data.TodoMessageSummaryData | null;
                    readonly created_at: string;
                    readonly updated_at: string;
                };
                export type TodoMessageSummaryData = {
                    readonly public_id: string;
                    readonly conversation_public_id: string;
                    readonly label: string;
                    readonly author_name: string;
                    readonly body_excerpt: string;
                };
                export type TodoTaskSummaryData = {
                    readonly public_id: string;
                    readonly title: string;
                    readonly main_container: App.Actions.Container.Data.ContainerSummaryData;
                };
                export type UpdateTodoData = {
                    readonly title: string;
                    readonly description: string | null;
                    readonly deadline: string | null;
                    readonly todo_date: string | null;
                    readonly remind_at: string | null;
                    readonly task_public_id: string | null;
                };
            }
        }
        namespace User {
            namespace Data {
                export type MeData = {
                    readonly name: string;
                    readonly email: string;
                    readonly stack_role: App.Enums.StackRole | null;
                    readonly is_admin: boolean;
                    readonly email_verified_at: string | null;
                    readonly has_stack: boolean;
                    readonly stack: App.Actions.User.Data.MeStackData | null;
                    readonly two_factor_enabled: boolean;
                };
                export type MeStackData = {
                    readonly public_id: string;
                    readonly name: string;
                };
                export type UserData = {
                    readonly name: string;
                    readonly stack_role: App.Enums.StackRole | null;
                };
            }
        }
    }
    namespace Enums {
        export type ActivityKind =
            | 'assigned'
            | 'mentioned'
            | 'replied'
            | 'task_done'
            | 'agent_finished'
            | 'agent_failed'
            | 'agent_question'
            | 'agent_plan';
        export type AgentActionOutcome = 'done' | 'pending';
        export type AgentApprovalKind =
            | 'create_subtasks'
            | 'change_task_status'
            | 'update_tasks'
            | 'create_tasks'
            | 'add_task_comment'
            | 'send_message'
            | 'send_email'
            | 'create_routine'
            | 'change_routine'
            | 'save_project_file'
            | 'outside_tool';
        export type AgentApprovalStatus =
            | 'pending'
            | 'approved'
            | 'denied'
            | 'failed'
            | 'expired';
        export type AgentFollowUpStatus = 'scheduled' | 'started' | 'cancelled';
        export type AgentKind = 'coding' | 'general' | 'code_review';
        export type AgentRunPurpose = 'work' | 'plan';
        export type AgentRunStatus =
            | 'queued'
            | 'running'
            | 'succeeded'
            | 'failed'
            | 'cancelled';
        export type AiProvider =
            | 'gemini'
            | 'openai'
            | 'anthropic'
            | 'openrouter';
        export type BookmarkKind =
            | 'container'
            | 'conversation'
            | 'sprint_series';
        export type BookmarkTab = 'tasks' | 'notes' | 'chat' | 'ask' | 'files';
        export type BulkTaskChange =
            | 'status'
            | 'type'
            | 'assignees'
            | 'due_date'
            | 'priority'
            | 'tags'
            | 'points'
            | 'move'
            | 'add_to_container';
        export type ConnectionAuth = 'token' | 'oauth';
        export type ContainerBriefStatus =
            | 'queued'
            | 'processing'
            | 'completed'
            | 'failed';
        export type ContainerType = 'sprint' | 'project' | 'list';
        export type ContainerView = 'list' | 'board';
        export type ContainerVisibility = 'stack' | 'invited';
        export type ConversationKind = 'direct' | 'chat' | 'channel';
        export type ConversationMessageKind =
            | 'message'
            | 'question'
            | 'approval';
        export type ConversationNotifications = 'all' | 'mentions' | 'muted';
        export type ConversationVisibility = 'public' | 'private';
        export type EmailNotificationKind =
            | 'assigned'
            | 'mentioned'
            | 'replied'
            | 'agent_waiting';
        export type EmailNotificationMode = 'batched' | 'daily_digest';
        export type ExportScope = 'stack' | 'person';
        export type ExportStatus = 'queued' | 'building' | 'ready' | 'failed';
        export type ForYouView = 'inbox' | 'later' | 'todos' | 'done';
        export type GatewayTool =
            | 'list_containers'
            | 'list_tasks'
            | 'list_tags'
            | 'get_task'
            | 'list_subtasks'
            | 'list_task_comments'
            | 'get_container'
            | 'get_project'
            | 'read_project_chat'
            | 'search_workspace'
            | 'add_task_comment'
            | 'send_message'
            | 'read_conversation'
            | 'schedule_follow_up'
            | 'propose_subtasks'
            | 'propose_tasks'
            | 'change_task_status'
            | 'propose_task_changes'
            | 'send_email'
            | 'list_routine_templates'
            | 'list_routines'
            | 'get_routine'
            | 'propose_routine'
            | 'propose_routine_change'
            | 'ask_on_task'
            | 'list_project_files'
            | 'get_project_file'
            | 'search_project_files'
            | 'read_project_file'
            | 'save_project_file'
            | 'request_greptile_review';
        export type GitHubCiTriggerOutcome =
            | 'started'
            | 'skipped_duplicate'
            | 'skipped_rate_limited'
            | 'skipped_disabled'
            | 'skipped_agent_unavailable'
            | 'skipped_container_unavailable';
        export type GitHubIssueTriggerOutcome =
            | 'started'
            | 'skipped_duplicate'
            | 'skipped_rate_limited'
            | 'skipped_disabled'
            | 'skipped_agent_unavailable'
            | 'skipped_container_unavailable';
        export type GreptileReviewStatus =
            | 'reviewing'
            | 'completed'
            | 'failed'
            | 'skipped';
        export type GreptileRiskLevel = 'low' | 'medium' | 'high' | 'critical';
        export type GroupMention =
            | 'everyone'
            | 'assignees'
            | 'watchers'
            | 'channel';
        export type MailProvider = 'smtp' | 'resend';
        export type ProjectFilePreview = 'text' | 'markdown' | 'pdf' | 'image';
        export type ProjectFileReader = 'text' | 'office' | 'ai';
        export type ProjectFileStatus =
            | 'processing'
            | 'ready'
            | 'unreadable'
            | 'failed';
        export type PromoteBacklogTarget = 'current' | 'upcoming';
        export type PullRequestChecksState =
            | 'success'
            | 'failure'
            | 'pending'
            | 'none';
        export type PullRequestReviewDecision =
            | 'approved'
            | 'changes_requested'
            | 'review_required'
            | 'none';
        export type PullRequestState = 'open' | 'draft' | 'closed' | 'merged';
        export type ReactionEmoji = 'thumbs_up' | 'heart' | 'laugh';
        export type RoutineAction =
            | 'comment'
            | 'tasks'
            | 'statuses'
            | 'chat'
            | 'email'
            | 'files';
        export type RoutineChangeKind =
            | 'created'
            | 'updated'
            | 'paused'
            | 'resumed'
            | 'deleted'
            | 'ran_now';
        export type RoutineChangeProposal =
            | 'update'
            | 'pause'
            | 'resume'
            | 'delete';
        export type RoutineDeliveryKind =
            | 'inbox'
            | 'channel'
            | 'task'
            | 'email';
        export type RoutineEmailSource = 'delivery' | 'send_email';
        export type RoutineEmailState =
            | 'awaiting_approval'
            | 'queued'
            | 'sending'
            | 'sent'
            | 'failed'
            | 'denied';
        export type RoutineEmailStatus =
            | 'queued'
            | 'sending'
            | 'sent'
            | 'failed';
        export type RoutineFrequency =
            | 'hourly'
            | 'daily'
            | 'weekly'
            | 'monthly';
        export type RoutineHistoryKind = 'run' | 'missed';
        export type RoutineMissReason = 'machine_off' | 'run_still_going';
        export type RoutinePermission = 'off' | 'ask_first' | 'do_it';
        export type RoutineStatus = 'pending' | 'active' | 'paused';
        export type RoutineTemplate =
            | 'weekly_project_status'
            | 'daily_standup'
            | 'weekly_report_file'
            | 'chat_action_items'
            | 'overdue_check_in'
            | 'daily_stale_tasks'
            | 'tasks_waiting_for_review'
            | 'weekly_finished_work';
        export type RuntimeKind =
            | 'machine'
            | 'cursor_cloud'
            | 'api'
            | 'greptile';
        export type SearchHitType =
            | 'task'
            | 'container'
            | 'comment'
            | 'note'
            | 'todo';
        export type SkillLevel = 'workspace' | 'project' | 'agent';
        export type StackRole = 'admin' | 'member' | 'guest';
        export type StandupNoteStatus =
            | 'queued'
            | 'processing'
            | 'completed'
            | 'failed';
        export type StatusType = 'open' | 'active' | 'done' | 'closed';
        export type TagColor =
            | 'red'
            | 'orange'
            | 'yellow'
            | 'green'
            | 'blue'
            | 'purple'
            | 'pink'
            | 'gray';
        export type TagScope = 'local' | 'global';
        export type TaskActivityEvent =
            | 'created'
            | 'deleted'
            | 'status_changed'
            | 'container_moved'
            | 'secondary_container_attached'
            | 'secondary_container_detached'
            | 'secondary_status_changed'
            | 'subtask_created'
            | 'subtask_promoted'
            | 'subtask_reparented'
            | 'subtasks_status_synced';
        export type TaskAgentState = 'waiting_for_answer' | 'planning';
        export type TaskChangeField =
            | 'title'
            | 'description'
            | 'type'
            | 'priority'
            | 'roi'
            | 'due_date'
            | 'time_estimate_minutes'
            | 'sprint_points'
            | 'team'
            | 'tags'
            | 'assignee'
            | 'stakeholders'
            | 'status';
        export type TaskCommentAgentKind = 'question' | 'plan';
        export type TaskPriority = 'low' | 'medium' | 'high' | 'urgent';
        export type TaskRoi = 'low' | 'medium' | 'high';
        export type TaskType = 'bug' | 'task' | 'idea' | 'notes';
        export type TodoSort =
            | 'deadline'
            | 'created_at_asc'
            | 'created_at_desc';
        export type UserKind = 'human' | 'agent' | 'integration';
    }
}
declare namespace Illuminate {
    export type CursorPaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            path: string;
            per_page: number;
            next_cursor: string | null;
            next_page_url: string | null;
            prev_cursor: string | null;
            prev_page_url: string | null;
        };
    };
    export type CursorPaginatorInterface<TKey, TValue> =
        Illuminate.CursorPaginator<TKey, TValue>;
    export type LengthAwarePaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            total: number;
            current_page: number;
            first_page_url: string;
            from: number | null;
            last_page: number;
            last_page_url: string;
            next_page_url: string | null;
            path: string;
            per_page: number;
            prev_page_url: string | null;
            to: number | null;
        };
    };
    export type LengthAwarePaginatorInterface<TKey, TValue> =
        Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
    namespace LaravelData {
        export type CursorPaginatedDataCollection<TKey, TValue> =
            Illuminate.CursorPaginator<TKey, TValue>;
        export type PaginatedDataCollection<TKey, TValue> =
            Illuminate.LengthAwarePaginator<TKey, TValue>;
    }
}

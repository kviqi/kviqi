<?php

namespace App\Actions\Export\Helpers;

/**
 * Which columns of each exported table go into an export. It is an allowlist: a column that
 * isn't listed under `allowed` never leaves kviqi, so a new secret column stays out by default.
 * Every column must still be listed under `allowed` or `omitted`; a test fails when a migration
 * adds one that is neither, so someone decides on purpose.
 *
 * `json` lists the allowed columns stored as JSON, which are written decoded. None of them holds
 * a credential: a routine's `delivery` has a channel, task or email addresses, its `permissions`
 * one level per action, and an agent's `tools` tool names. `keys` names a link table's key, for a
 * table without an `id`.
 */
class ExportColumns
{
    /**
     * @var array<string, array{allowed: list<string>, omitted: list<string>, json?: list<string>, keys?: list<string>}>
     */
    public const array TABLES = [
        'containers' => [
            'allowed' => ['id', 'public_id', 'type', 'name', 'description', 'visibility', 'show_description', 'show_done_by_default', 'default_view', 'status_set_id', 'sprint_series_id', 'sprint_series_role', 'series_sequence', 'start_date', 'end_date', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'deleted_at'],
        ],
        'tasks' => [
            'allowed' => ['id', 'public_id', 'container_id', 'parent_task_id', 'source_message_id', 'status_id', 'team_id', 'type', 'title', 'description', 'due_date', 'time_estimate_minutes', 'sprint_points', 'priority', 'roi', 'sort_order', 'created_at', 'updated_at'],
            'omitted' => ['deleted_at'],
        ],
        'task_comments' => [
            'allowed' => ['id', 'public_id', 'task_id', 'user_id', 'parent_id', 'body', 'edited_at', 'agent_kind', 'created_at', 'updated_at'],
            'omitted' => ['deleted_at'],
        ],
        'todos' => [
            'allowed' => ['id', 'public_id', 'user_id', 'task_id', 'task_comment_id', 'conversation_message_id', 'title', 'description', 'deadline', 'todo_date', 'remind_at', 'completed_at', 'created_at', 'updated_at'],
            'omitted' => [],
        ],
        'conversations' => [
            'allowed' => ['id', 'public_id', 'container_id', 'kind', 'title', 'visibility', 'description', 'created_by', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'pair_key'],
        ],
        'conversation_messages' => [
            'allowed' => ['id', 'public_id', 'conversation_id', 'user_id', 'task_id', 'run_id', 'approval_id', 'kind', 'body', 'edited_at', 'created_at', 'updated_at'],
            'omitted' => [],
        ],
        'project_notes' => [
            'allowed' => ['id', 'public_id', 'container_id', 'user_id', 'body', 'pinned_at', 'edited_at', 'created_at', 'updated_at'],
            'omitted' => ['deleted_at'],
        ],
        'ai_agents' => [
            'allowed' => ['id', 'public_id', 'user_id', 'owner_user_id', 'runtime_id', 'tool', 'name', 'kind', 'instructions', 'model', 'tools', 'active', 'run_cost_cap_usd', 'plan_first', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'deleted_at'],
            'json' => ['tools'],
        ],
        'ai_routines' => [
            'allowed' => ['id', 'public_id', 'owner_user_id', 'agent_id', 'container_id', 'name', 'instructions', 'skill_names', 'allowed_recipients', 'schedule', 'permissions', 'delivery', 'status', 'paused_reason', 'next_run_at', 'last_run_at', 'last_run_id', 'failure_count', 'created_by_run_id', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'deleted_at'],
            'json' => ['skill_names', 'allowed_recipients', 'schedule', 'permissions', 'delivery'],
        ],
        'project_files' => [
            'allowed' => ['id', 'public_id', 'container_id', 'uploaded_by', 'requested_by', 'task_id', 'comment_id', 'name', 'current_version_id', 'summary', 'status', 'reader', 'unreadable_reason', 'chunk_count', 'text_characters', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'deleted_at'],
        ],
        'project_file_versions' => [
            'allowed' => ['id', 'file_id', 'number', 'mime_type', 'size', 'sha256', 'uploaded_by', 'created_at'],
            'omitted' => ['disk', 'path'],
        ],
        'users' => [
            'allowed' => ['id', 'name', 'email', 'avatar_emoji', 'kind', 'stack_role', 'created_at', 'updated_at'],
            'omitted' => ['password', 'remember_token', 'email_verified_at', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'is_admin', 'stack_id'],
        ],
        'task_container_placements' => [
            'allowed' => ['id', 'task_id', 'container_id', 'status_id', 'sort_order', 'created_at', 'updated_at'],
            'omitted' => ['deleted_at'],
        ],
        'sprint_series' => [
            'allowed' => ['id', 'public_id', 'name', 'status_set_id', 'length_days', 'created_at', 'updated_at'],
            'omitted' => ['stack_id'],
        ],
        'task_assignees' => [
            'allowed' => ['task_id', 'user_id'],
            'omitted' => [],
            'keys' => ['task_id', 'user_id'],
        ],
        'tags' => [
            'allowed' => ['id', 'public_id', 'container_id', 'name', 'color', 'created_at', 'updated_at'],
            'omitted' => ['stack_id', 'scope_key', 'normalized_name'],
        ],
        'task_tags' => [
            'allowed' => ['task_id', 'tag_id'],
            'omitted' => [],
            'keys' => ['task_id', 'tag_id'],
        ],
        'teams' => [
            'allowed' => ['id', 'name', 'key', 'created_at', 'updated_at'],
            'omitted' => ['stack_id'],
        ],
        'status_sets' => [
            'allowed' => ['id', 'name', 'key', 'created_at', 'updated_at'],
            'omitted' => ['stack_id'],
        ],
        'statuses' => [
            'allowed' => ['id', 'status_set_id', 'key', 'name', 'color', 'sort_order', 'type', 'created_at', 'updated_at'],
            'omitted' => [],
        ],
        'user_notification_settings' => [
            'allowed' => ['email_assigned', 'email_mentioned', 'email_replied', 'email_agent_waiting', 'email_mode', 'digest_hour', 'digest_timezone', 'created_at', 'updated_at'],
            'omitted' => ['id', 'user_id', 'last_digest_sent_at'],
        ],
    ];

    /**
     * The columns of a table that may go into an export.
     *
     * @return list<string>
     */
    public function allowed(string $table): array
    {
        return self::TABLES[$table]['allowed'];
    }

    /**
     * The columns a link table is ordered by, or null for a table read by its `id`.
     *
     * @return list<string>|null
     */
    public function keys(string $table): ?array
    {
        return self::TABLES[$table]['keys'] ?? null;
    }

    /**
     * One row as it goes into an export: only its allowed columns, JSON columns decoded.
     *
     * @param  array<string, mixed>|object  $row
     * @return array<string, mixed>
     */
    public function row(string $table, array|object $row): array
    {
        $row = (array) $row;
        $json = self::TABLES[$table]['json'] ?? [];
        $exported = [];

        foreach ($this->allowed($table) as $column) {
            $value = $row[$column] ?? null;
            $exported[$column] = in_array($column, $json, true) && is_string($value) ? json_decode($value, true) : $value;
        }

        return $exported;
    }
}

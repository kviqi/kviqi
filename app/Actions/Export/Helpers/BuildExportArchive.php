<?php

namespace App\Actions\Export\Helpers;

use App\Actions\Task\Helpers\ApplyVisibleTasksScope;
use App\Enums\ConversationKind;
use App\Enums\ExportScope;
use App\Models\StackExport;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Builds an export's zip: one JSON file per kind (ids kept, only `ExportColumns`' allowed
 * columns), the project files' current versions as they were uploaded under `files/`, and a
 * `manifest.json`. Rows are streamed per chunk into temporary files, so memory stays flat.
 *
 * It runs without a signed-in person, so every query names its stack itself; nothing deleted
 * goes in. A stack export has the stack's projects, sprints, lists, tasks, comments, group chats
 * and channels, notes, agents, routines and files, plus the members, teams, statuses, tags and
 * assignees they point at. It ignores `visibility` on purpose: a stack admin exports the whole
 * stack, private projects and channels included, and the export page says so. It has no direct
 * conversations and no personal todos: those are each person's own, in their personal export. A
 * personal export has the
 * person's profile, the tasks they are assigned to and can still see, and what they wrote, own
 * or uploaded. A stack export also keeps where tasks are placed in other sprints and lists, and
 * the sprint series its sprints belong to.
 */
class BuildExportArchive
{
    /**
     * The version of the zip's layout, for a later import.
     */
    public const int FORMAT_VERSION = 1;

    /**
     * The start of each build's work dir's name, in the system's temporary folder.
     */
    public const string WORK_DIR_PREFIX = 'kviqi-export-';

    /**
     * How many rows are read at a time.
     */
    private const int CHUNK = 500;

    public function __construct(
        private readonly ExportColumns $columns,
        private readonly ApplyVisibleTasksScope $applyVisibleTasksScope,
    ) {}

    /**
     * The disk exports are stored on: the default disk, unless it serves its files to anyone
     * with the address (the `public` disk), since only the signed download may hand out a zip.
     * Then the private `local` disk.
     */
    public static function disk(): string
    {
        $default = (string) config('filesystems.default');

        return config("filesystems.disks.{$default}.visibility") === 'public' ? 'local' : $default;
    }

    /**
     * Build the zip and store it on `disk()`.
     *
     * @return array{disk: string, path: string, size: int, counts: array<string, int>}
     */
    public function handle(StackExport $export): array
    {
        $workDir = sys_get_temp_dir().'/'.self::WORK_DIR_PREFIX.Str::random(16);
        File::ensureDirectoryExists($workDir);

        try {
            $zipPath = $workDir.'/export.zip';
            $zip = new ZipArchive;

            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('The export zip could not be created.');
            }

            $counts = [];
            $stackId = (int) $export->stack_id;
            $userId = (int) $export->user_id;
            $kinds = $export->scope === ExportScope::Stack ? $this->stackKinds($stackId) : $this->personKinds($stackId, $export->user()->firstOrFail());

            foreach ($kinds as $kind => [$table, $query]) {
                $counts[$kind] = $this->writeRows($workDir."/{$kind}.json", $table, $query);
                $zip->addFile($workDir."/{$kind}.json", "{$kind}.json");
            }

            // Files without a project (a chat upload) go in too.
            $files = $this->inLiveContainerOrNone(DB::table('project_files')->where('stack_id', $stackId)->whereNull('deleted_at'), $stackId);

            if ($export->scope === ExportScope::Person) {
                $files->where('uploaded_by', $userId);
            }

            $skipped = [];
            $counts['files'] = $this->writeFiles($zip, $workDir, $files, $skipped);

            if ($export->scope === ExportScope::Person) {
                $this->writeJson($workDir.'/profile.json', $this->profile($userId));
                $zip->addFile($workDir.'/profile.json', 'profile.json');
            }

            $this->writeJson($workDir.'/manifest.json', [
                'format_version' => self::FORMAT_VERSION,
                'app' => config('app.name'),
                'scope' => $export->scope->value,
                'exported_at' => now()->toIso8601String(),
                'counts' => $counts,
                'skipped_files' => $skipped,
            ]);
            $zip->addFile($workDir.'/manifest.json', 'manifest.json');

            if (! $zip->close()) {
                throw new RuntimeException('The export zip could not be written.');
            }

            $disk = self::disk();
            $path = "exports/{$stackId}/{$export->public_id}.zip";
            $stream = fopen($zipPath, 'rb');

            if ($stream === false || ! Storage::disk($disk)->writeStream($path, $stream)) {
                throw new RuntimeException('The export zip could not be stored.');
            }

            if (is_resource($stream)) {
                fclose($stream);
            }

            return ['disk' => $disk, 'path' => $path, 'size' => (int) filesize($zipPath), 'counts' => $counts];
        } finally {
            File::deleteDirectory($workDir);
        }
    }

    /**
     * What a stack export holds, kind by kind: the file's name, its table and the rows.
     *
     * @return array<string, array{0: string, 1: Builder}>
     */
    private function stackKinds(int $stackId): array
    {
        $containers = fn (): Builder => DB::table('containers')->where('stack_id', $stackId)->whereNull('deleted_at');
        $tasks = fn (): Builder => DB::table('tasks')->whereIn('container_id', $this->liveContainerIds($stackId))->whereNull('deleted_at');
        $chats = fn (): Builder => $this->inLiveContainerOrNone(DB::table('conversations')
            ->where('stack_id', $stackId)
            ->whereIn('kind', array_map(fn (ConversationKind $kind): string => $kind->value, ConversationKind::groups())), $stackId);
        $statusSets = fn (): Builder => DB::table('status_sets')->where('stack_id', $stackId);

        return [
            'projects' => ['containers', $containers()->where('type', 'project')],
            'sprints' => ['containers', $containers()->where('type', 'sprint')],
            'lists' => ['containers', $containers()->where('type', 'list')],
            'tasks' => ['tasks', $tasks()->whereNull('parent_task_id')],
            'subtasks' => ['tasks', $tasks()->whereNotNull('parent_task_id')],
            'task_assignees' => ['task_assignees', DB::table('task_assignees')->whereIn('task_id', $tasks()->select('id'))],
            'task_placements' => ['task_container_placements', DB::table('task_container_placements')
                ->whereIn('task_id', $tasks()->select('id'))
                ->whereIn('container_id', $this->liveContainerIds($stackId))
                ->whereNull('deleted_at')],
            'sprint_series' => ['sprint_series', DB::table('sprint_series')->where('stack_id', $stackId)],
            'tags' => ['tags', DB::table('tags')->where('stack_id', $stackId)],
            'task_tags' => ['task_tags', DB::table('task_tags')->whereIn('task_id', $tasks()->select('id'))],
            'comments' => ['task_comments', DB::table('task_comments')->whereIn('task_id', $tasks()->select('id'))->whereNull('deleted_at')],
            'chats' => ['conversations', $chats()],
            'chat_messages' => ['conversation_messages', DB::table('conversation_messages')->whereIn('conversation_id', $chats()->select('id'))],
            'notes' => ['project_notes', DB::table('project_notes')->whereIn('container_id', $this->liveContainerIds($stackId))->whereNull('deleted_at')],
            'agents' => ['ai_agents', DB::table('ai_agents')->where('stack_id', $stackId)->whereNull('deleted_at')],
            'routines' => ['ai_routines', DB::table('ai_routines')->where('stack_id', $stackId)->whereNull('deleted_at')],
            'users' => ['users', DB::table('users')->where('stack_id', $stackId)],
            'teams' => ['teams', DB::table('teams')->where('stack_id', $stackId)],
            'status_sets' => ['status_sets', $statusSets()],
            'statuses' => ['statuses', DB::table('statuses')->whereIn('status_set_id', $statusSets()->select('id'))],
        ];
    }

    /**
     * What a personal export holds, kind by kind.
     *
     * @return array<string, array{0: string, 1: Builder}>
     */
    private function personKinds(int $stackId, User $user): array
    {
        $userId = (int) $user->id;
        $tasks = fn (): Builder => DB::table('tasks')->whereIn('container_id', $this->liveContainerIds($stackId))->whereNull('deleted_at');
        // Only tasks they can still open: being taken off a project leaves their assignments. A
        // subquery, not a list of ids, so someone with many tasks stays under the database's limit.
        $assigned = $this->applyVisibleTasksScope
            ->handle(Task::query()->whereHas('assignees', fn ($query) => $query->where('users.id', $userId)), $user)
            ->select('tasks.id')
            ->toBase();
        $assignedTasks = fn (): Builder => $tasks()->whereIn('id', $assigned);
        $chats = fn (): Builder => $this->inLiveContainerOrNone(DB::table('conversations')
            ->where('stack_id', $stackId)
            ->whereIn('id', DB::table('conversation_participants')->where('user_id', $userId)->select('conversation_id')), $stackId);

        return [
            'tasks' => ['tasks', $assignedTasks()->whereNull('parent_task_id')],
            'subtasks' => ['tasks', $assignedTasks()->whereNotNull('parent_task_id')],
            'task_assignees' => ['task_assignees', DB::table('task_assignees')->where('user_id', $userId)->whereIn('task_id', $assignedTasks()->select('id'))],
            'comments' => ['task_comments', DB::table('task_comments')->where('user_id', $userId)->whereIn('task_id', $tasks()->select('id'))->whereNull('deleted_at')],
            'todos' => ['todos', DB::table('todos')->where('user_id', $userId)],
            'chats' => ['conversations', $chats()],
            'chat_messages' => ['conversation_messages', DB::table('conversation_messages')->where('user_id', $userId)->whereIn('conversation_id', $chats()->select('id'))],
            'notes' => ['project_notes', DB::table('project_notes')->where('user_id', $userId)->whereIn('container_id', $this->liveContainerIds($stackId))->whereNull('deleted_at')],
            'agents' => ['ai_agents', DB::table('ai_agents')->where('stack_id', $stackId)->where('owner_user_id', $userId)->whereNull('deleted_at')],
            'routines' => ['ai_routines', DB::table('ai_routines')->where('stack_id', $stackId)->where('owner_user_id', $userId)->whereNull('deleted_at')],
        ];
    }

    private function liveContainerIds(int $stackId): Builder
    {
        return DB::table('containers')->where('stack_id', $stackId)->whereNull('deleted_at')->select('id');
    }

    /**
     * Only rows in a live project, sprint or list, or in none at all (a group chat, a chat upload).
     */
    private function inLiveContainerOrNone(Builder $query, int $stackId): Builder
    {
        return $query->where(fn (Builder $where) => $where
            ->whereNull('container_id')
            ->orWhereIn('container_id', $this->liveContainerIds($stackId)));
    }

    /**
     * Stream the rows into a JSON array. Returns how many there were.
     */
    /**
     * @param  (callable(list<array<string, mixed>>): list<array<string, mixed>>)|null  $eachChunk  changes each chunk's exported rows before they are written
     */
    private function writeRows(string $path, string $table, Builder $query, ?callable $eachChunk = null): int
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException("The export file {$path} could not be opened.");
        }

        $count = 0;
        fwrite($handle, '[');

        $write = function ($rows) use ($handle, $table, $eachChunk, &$count): void {
            $exported = [];

            foreach ($rows as $row) {
                $exported[] = $this->columns->row($table, $row);
            }

            if ($eachChunk !== null) {
                $exported = $eachChunk($exported);
            }

            foreach ($exported as $row) {
                fwrite($handle, ($count === 0 ? "\n" : ",\n").$this->encode($row));
                $count++;
            }
        };

        $query->select($this->columns->allowed($table));
        $keys = $this->columns->keys($table);

        // A link table has no `id`; it is read in the order of its key instead.
        if ($keys === null) {
            $query->chunkById(self::CHUNK, $write);
        } else {
            foreach ($keys as $key) {
                $query->orderBy($key);
            }

            $query->chunk(self::CHUNK, $write);
        }

        fwrite($handle, $count === 0 ? "]\n" : "\n]\n");
        fclose($handle);

        return $count;
    }

    /**
     * Write `files.json` and put each file's current version in the zip, byte for byte, under
     * `files/<file id>/<name>`. A file whose bytes can't be read or don't copy whole keeps its
     * record, with no `export_path`, and is listed in `$skipped` (and the log). Returns how many
     * files there were.
     *
     * A file on a local disk is zipped straight from where it is. Any other file is copied into
     * the work dir first, so building the zip needs about as much free temporary space as the
     * stack's files take.
     *
     * @param  list<array{id: int, public_id: string, name: string, reason: string}>  $skipped
     */
    private function writeFiles(ZipArchive $zip, string $workDir, Builder $files, array &$skipped): int
    {
        $bytesDir = $workDir.'/files';
        File::ensureDirectoryExists($bytesDir);

        $count = $this->writeRows($workDir.'/files.json', 'project_files', $files, function (array $chunk) use ($zip, $bytesDir, &$skipped): array {
            $versions = DB::table('project_file_versions')
                ->whereIn('id', array_values(array_filter(array_column($chunk, 'current_version_id'))))
                ->get()
                ->keyBy('id');

            foreach ($chunk as $index => $file) {
                $version = $versions->get($file['current_version_id']);
                $file['version'] = $version === null ? null : $this->columns->row('project_file_versions', $version);
                $file['export_path'] = null;
                $entry = 'files/'.$file['public_id'].'/'.$this->entryName((string) $file['name']);
                $reason = $version === null
                    ? 'It has no current version.'
                    : $this->addFile($zip, (string) $version->disk, (string) $version->path, $version->size === null ? null : (int) $version->size, $bytesDir.'/'.$file['public_id'], $entry);

                if ($reason === null) {
                    $file['export_path'] = $entry;
                } else {
                    $skipped[] = ['id' => (int) $file['id'], 'public_id' => (string) $file['public_id'], 'name' => (string) $file['name'], 'reason' => $reason];
                    Log::warning('A project file was left out of an export.', ['file_id' => $file['id'], 'reason' => $reason]);
                }

                $chunk[$index] = $file;
            }

            return $chunk;
        });

        $zip->addFile($workDir.'/files.json', 'files.json');

        return $count;
    }

    /**
     * Put one file version's bytes, stored at `$path` on `$disk`, in the zip as `$entry`; a file
     * on a disk that isn't local is copied to `$copy` first. Returns why it couldn't, or null
     * when it did.
     */
    private function addFile(ZipArchive $zip, string $disk, string $path, ?int $expected, string $copy, string $entry): ?string
    {
        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            $source = Storage::disk($disk)->path($path);

            if (! is_file($source)) {
                return 'Its stored bytes are missing.';
            }

            if ($expected !== null && filesize($source) !== $expected) {
                return 'Its stored bytes are not the size it was uploaded with.';
            }

            return $zip->addFile($source, $entry) ? null : 'It could not be added to the zip.';
        }

        $stream = Storage::disk($disk)->readStream($path);

        if (! is_resource($stream)) {
            return 'Its stored bytes are missing.';
        }

        $target = fopen($copy, 'wb');

        if ($target === false) {
            fclose($stream);

            throw new RuntimeException('A project file could not be copied into the export.');
        }

        $copied = stream_copy_to_stream($stream, $target);
        fclose($target);
        fclose($stream);

        if ($copied === false || ($expected !== null && $copied !== $expected)) {
            File::delete($copy);

            return 'Its stored bytes could not be read whole.';
        }

        return $zip->addFile($copy, $entry) ? null : 'It could not be added to the zip.';
    }

    /**
     * The person's profile and notification settings.
     *
     * @return array<string, mixed>
     */
    private function profile(int $userId): array
    {
        $user = DB::table('users')->where('id', $userId)->first();
        $settings = DB::table('user_notification_settings')->where('user_id', $userId)->first();

        return [
            ...($user === null ? [] : $this->columns->row('users', $user)),
            'notification_settings' => $settings === null ? null : $this->columns->row('user_notification_settings', $settings),
        ];
    }

    /**
     * A file's name as a single zip entry: no folders, never empty.
     */
    private function entryName(string $name): string
    {
        $name = trim(str_replace(['/', '\\', "\0"], '-', $name), " .\t\n\r");

        return $name === '' ? 'file' : $name;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeJson(string $path, array $data): void
    {
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function encode(array $row): string
    {
        return json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}

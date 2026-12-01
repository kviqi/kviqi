import { router, useHttp } from '@inertiajs/react';
import { ChevronDown, Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { TaskTagBadges } from '@/components/containers/task-tag-badges';
import type { TContainerTaskData } from '@/components/containers/types';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { useTaskTagCatalog } from '@/hooks/use-task-tag-catalog';
import { cn } from '@/lib/utils';
import { sync as syncTaskTags } from '@/routes/tasks/tags';

type TTag = TContainerTaskData['tags'][number];

const DEFAULT_TAG_COLOR: TTag['color'] = 'blue';

export interface ITaskTagPickerProps {
    containerPublicId: string;
    taskPublicId: string;
    tags: TTag[];
}

export function TaskTagPicker({
    containerPublicId,
    taskPublicId,
    tags,
}: ITaskTagPickerProps) {
    const [open, setOpen] = useState(false);
    const [draft, setDraft] = useState('');
    const [selectedIds, setSelectedIds] = useState(() =>
        tags.map((tag) => tag.public_id),
    );
    const catalog = useTaskTagCatalog(containerPublicId, open);
    const syncRequest = useHttp({ tag_public_ids: [] as string[] });
    const selected = resolveTags(selectedIds, tags, catalog.tags);

    const select = async (tag: TTag): Promise<void> => {
        const ids = selectedIds.includes(tag.public_id)
            ? selectedIds.filter((id) => id !== tag.public_id)
            : [...selectedIds, tag.public_id];

        setSelectedIds(ids);

        try {
            syncRequest.transform(() => ({
                container_public_id: containerPublicId,
                tag_public_ids: ids,
            }));
            await syncRequest.submit(syncTaskTags({ task: taskPublicId }));
            router.reload({ only: ['tasks', 'task'] });
        } catch {
            setSelectedIds(selectedIds);
            toast.error('Could not update task tags');
        }
    };

    const create = async (): Promise<void> => {
        const name = draft.trim();

        if (!name || catalog.processing) {
            return;
        }

        const existing = catalog.tags.find(
            (tag) => tag.name.toLocaleLowerCase() === name.toLocaleLowerCase(),
        );

        if (existing) {
            setDraft('');

            if (!selectedIds.includes(existing.public_id)) {
                await select(existing);
            }

            return;
        }

        const created = await catalog.create(name, DEFAULT_TAG_COLOR);

        if (!created) {
            return;
        }

        setDraft('');

        if (!selectedIds.includes(created.public_id)) {
            await select(created);
        }
    };

    return (
        <div className="relative h-full w-full">
            <DropdownMenu open={open} onOpenChange={setOpen}>
                <DropdownMenuTrigger
                    type="button"
                    className="flex h-full min-h-[34px] w-full items-center bg-transparent px-3 pr-7 text-left text-[13.5px] outline-none"
                >
                    {selected.length > 0 ? (
                        <TaskTagBadges
                            tags={selected}
                            className="flex-nowrap overflow-hidden"
                        />
                    ) : (
                        <span className="text-muted-foreground">None</span>
                    )}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="start"
                    className="z-[60] w-(--radix-dropdown-menu-trigger-width) min-w-56 p-0"
                    onCloseAutoFocus={(event) => event.preventDefault()}
                >
                    <div className="max-h-56 overflow-y-auto p-1">
                        {catalog.isLoading ? (
                            <div className="space-y-1 p-1">
                                <Skeleton className="h-8 w-full" />
                                <Skeleton className="h-8 w-full" />
                            </div>
                        ) : catalog.tags.length > 0 ? (
                            catalog.tags.map((tag) => (
                                <DropdownMenuCheckboxItem
                                    key={tag.public_id}
                                    checked={selectedIds.includes(
                                        tag.public_id,
                                    )}
                                    onSelect={(event) => {
                                        event.preventDefault();
                                        void select(tag);
                                    }}
                                >
                                    <TaskTagBadges tags={[tag]} />
                                </DropdownMenuCheckboxItem>
                            ))
                        ) : (
                            <p className="px-2 py-1.5 text-sm text-muted-foreground">
                                No tags yet
                            </p>
                        )}
                    </div>
                    <form
                        className="flex items-center gap-1.5 border-t border-border p-1.5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            void create();
                        }}
                    >
                        <Input
                            aria-label="Add a tag"
                            placeholder="Add a tag"
                            value={draft}
                            onChange={(event) => setDraft(event.target.value)}
                            onKeyDown={(event) => event.stopPropagation()}
                            className="h-8"
                        />
                        <Button
                            type="submit"
                            size="icon"
                            variant="ghost"
                            className="size-8 shrink-0"
                            disabled={catalog.processing || draft.trim() === ''}
                            aria-label="Add tag"
                        >
                            <Plus className="size-4" />
                        </Button>
                    </form>
                    {catalog.errors.name ? (
                        <p
                            role="alert"
                            className="px-2 pb-2 text-sm text-destructive"
                        >
                            {catalog.errors.name}
                        </p>
                    ) : null}
                </DropdownMenuContent>
            </DropdownMenu>
            <ChevronDown
                className={cn(
                    'pointer-events-none absolute top-1/2 right-[11px] size-2.5 -translate-y-1/2 text-muted-foreground',
                )}
                aria-hidden
            />
        </div>
    );
}

function resolveTags(ids: string[], assigned: TTag[], catalog: TTag[]): TTag[] {
    const byId = new Map<string, TTag>();

    for (const tag of assigned) {
        byId.set(tag.public_id, tag);
    }

    for (const tag of catalog) {
        byId.set(tag.public_id, tag);
    }

    return ids.flatMap((id) => {
        const tag = byId.get(id);

        return tag ? [tag] : [];
    });
}

import { useState } from 'react';
import type { ReactNode } from 'react';
import { ContainerDot } from '@/components/containers/container-dot';
import { TaskSelectionMenuFootnote } from '@/components/containers/task-selection-bar-menu';
import type { TSidebarContainerData } from '@/components/containers/types';
import { MenuInput } from '@/components/menu-input';
import { SegmentedControl } from '@/components/segmented-control';
import {
    DropdownMenuItem,
    DropdownMenuLabel,
} from '@/components/ui/dropdown-menu';
import { useSidebarData } from '@/hooks/use-sidebar-data';

export type TTaskSelectionContainerMode = 'move' | 'add';

const MODE_OPTIONS: { value: TTaskSelectionContainerMode; label: string }[] = [
    { value: 'move', label: 'Move to' },
    { value: 'add', label: 'Also add to' },
];

const GROUPS: { label: string; types: TSidebarContainerData['type'][] }[] = [
    { label: 'Projects', types: ['project', 'list'] },
    { label: 'Sprints', types: ['sprint'] },
];

export interface ITaskSelectionContainerPickerProps {
    /** Move or also add, with a switch between them; left out for a plain pick. */
    mode?: {
        value: TTaskSelectionContainerMode;
        onChange(mode: TTaskSelectionContainerMode): void;
    };
    /** Containers not to offer, such as the one you're in. */
    excludedPublicIds: string[];
    /** A line under the list on what picking does. */
    footnote?: ReactNode;
    onPick(target: TSidebarContainerData): void;
}

/**
 * Pick a project or sprint from the sidebar's containers: to move the
 * selected tasks there or also add them there, or to attach a whole list.
 */
export function TaskSelectionContainerPicker({
    mode,
    excludedPublicIds,
    footnote,
    onPick,
}: ITaskSelectionContainerPickerProps) {
    const { containers } = useSidebarData();
    const [query, setQuery] = useState('');
    const targets = containers.filter(
        (item) =>
            !excludedPublicIds.includes(item.public_id) &&
            item.name
                .toLocaleLowerCase()
                .includes(query.trim().toLocaleLowerCase()),
    );

    return (
        <>
            <div className="flex flex-col gap-1.5 p-1">
                {mode ? (
                    <SegmentedControl
                        aria-label="Move or also add"
                        size="sm"
                        value={mode.value}
                        options={MODE_OPTIONS}
                        onChange={mode.onChange}
                        className="w-full *:flex-1"
                    />
                ) : null}
                <MenuInput
                    aria-label="Find a project or sprint"
                    placeholder="Find a project or sprint"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    className="h-8"
                />
            </div>
            <div className="max-h-72 overflow-y-auto">
                {GROUPS.map((group) => {
                    const items = targets.filter((item) =>
                        group.types.includes(item.type),
                    );

                    return items.length > 0 ? (
                        <div
                            key={group.label}
                            role="group"
                            aria-label={group.label}
                        >
                            <DropdownMenuLabel className="text-xs text-muted-foreground">
                                {group.label}
                            </DropdownMenuLabel>
                            {items.map((item) => (
                                <DropdownMenuItem
                                    key={item.public_id}
                                    onSelect={() => onPick(item)}
                                >
                                    <ContainerDot publicId={item.public_id} />
                                    <span className="truncate">
                                        {item.name}
                                    </span>
                                </DropdownMenuItem>
                            ))}
                        </div>
                    ) : null;
                })}
                {targets.length === 0 ? (
                    <p className="px-2 py-3 text-sm text-muted-foreground">
                        {query.trim() === ''
                            ? 'No other projects or sprints yet.'
                            : `Nothing matches “${query.trim()}”.`}
                    </p>
                ) : null}
            </div>
            {footnote ? (
                <TaskSelectionMenuFootnote>
                    {footnote}
                </TaskSelectionMenuFootnote>
            ) : null}
        </>
    );
}

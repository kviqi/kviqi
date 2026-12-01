import { FolderKanban, List, Plus, Repeat } from 'lucide-react';
import { useState } from 'react';
import { CreateContainerDialog } from '@/components/containers/create-container-dialog';
import type { TCreateKind } from '@/components/containers/create-container-dialog';
import type { TNavigationStatusSetData } from '@/components/containers/types';
import { SIDEBAR_PANEL_ACTION_CLASS } from '@/components/sidebar/sidebar-panel-action';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface ISidebarCreateMenuProps {
    statusSets: TNavigationStatusSetData[];
}

export function SidebarCreateMenu({ statusSets }: ISidebarCreateMenuProps) {
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const [initialKind, setInitialKind] = useState<TCreateKind>('project');

    const handleOpenDialog = (kind: TCreateKind): void => {
        setInitialKind(kind);
        setIsDialogOpen(true);
    };

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <button
                        type="button"
                        aria-label="New project, list or sprint series"
                        title="New project, list or sprint series"
                        className={SIDEBAR_PANEL_ACTION_CLASS}
                    >
                        <Plus
                            className="size-[18px]"
                            strokeWidth={2}
                            aria-hidden
                        />
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" side="bottom" className="w-56">
                    <DropdownMenuLabel>New</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        onSelect={() => handleOpenDialog('sprint-series')}
                    >
                        <Repeat />
                        Sprint series
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onSelect={() => handleOpenDialog('project')}
                    >
                        <FolderKanban />
                        Project
                    </DropdownMenuItem>
                    <DropdownMenuItem onSelect={() => handleOpenDialog('list')}>
                        <List />
                        List
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>

            <CreateContainerDialog
                open={isDialogOpen}
                initialKind={initialKind}
                statusSets={statusSets}
                onOpenChange={setIsDialogOpen}
            />
        </>
    );
}

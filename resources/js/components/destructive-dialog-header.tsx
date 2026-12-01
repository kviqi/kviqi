import type { LucideIcon } from 'lucide-react';
import { Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { DialogDescription, DialogTitle } from '@/components/ui/dialog';

export interface IDestructiveDialogHeaderProps {
    title: string;
    description: ReactNode;
    icon?: LucideIcon;
}

/**
 * The top of a destructive dialog: a red icon tile beside the title and what
 * will happen.
 */
export function DestructiveDialogHeader({
    title,
    description,
    icon: Icon = Trash2,
}: IDestructiveDialogHeaderProps) {
    return (
        <div data-slot="dialog-header" className="flex gap-3.5 pt-0.5 pr-8">
            <span
                aria-hidden
                className="flex size-[38px] shrink-0 items-center justify-center rounded-[10px] bg-destructive/10 text-destructive-foreground"
            >
                <Icon className="size-[19px]" />
            </span>
            <div className="min-w-0 space-y-1">
                <DialogTitle>{title}</DialogTitle>
                <DialogDescription>{description}</DialogDescription>
            </div>
        </div>
    );
}

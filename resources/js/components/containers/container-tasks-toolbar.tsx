import { SlidersHorizontal } from 'lucide-react';
import type { ReactNode } from 'react';
import { SwitchTrack } from '@/components/ui/switch-track';

export interface IContainerTasksToolbarProps {
    /** The view switcher. */
    children: ReactNode;
    includeDone: boolean;
    onIncludeDoneChange(includeDone: boolean): void;
    /** Opens the column picker; the list layout only. */
    onCustomize?(): void;
    /** The agent chat panel's toggle, after the other controls. */
    chatToggle?: ReactNode;
}

/**
 * Views on the left; "Show done", the column picker and the agent chat's
 * toggle on the right, or on a row under the views on phones.
 */
export function ContainerTasksToolbar({
    children,
    includeDone,
    onIncludeDoneChange,
    onCustomize,
    chatToggle,
}: IContainerTasksToolbarProps) {
    return (
        <div className="mt-3.5 flex flex-wrap items-center gap-2 border-b border-border pb-2.5">
            {children}
            <div className="ml-auto flex items-center gap-2 max-md:basis-full max-md:justify-end">
                <button
                    type="button"
                    role="switch"
                    aria-checked={includeDone}
                    onClick={() => onIncludeDoneChange(!includeDone)}
                    className="inline-flex h-[30px] items-center gap-2 rounded-[7px] border border-input bg-background px-2.5 text-[13px] text-foreground/80 transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring pointer-coarse:h-11"
                >
                    Show done
                    <SwitchTrack checked={includeDone} />
                </button>
                {onCustomize ? (
                    <button
                        type="button"
                        onClick={onCustomize}
                        aria-label="Customize columns"
                        title="Customize columns"
                        className="inline-flex size-[30px] items-center justify-center rounded-[7px] border border-input bg-background text-foreground/80 transition-colors outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring pointer-coarse:size-11"
                    >
                        <SlidersHorizontal className="size-[15px]" />
                    </button>
                ) : null}
                {chatToggle}
            </div>
        </div>
    );
}

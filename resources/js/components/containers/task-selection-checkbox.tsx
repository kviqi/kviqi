import * as CheckboxPrimitive from '@radix-ui/react-checkbox';
import { Check, Minus } from 'lucide-react';
import type { MouseEvent, ReactNode } from 'react';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export type TTaskSelectionCheckState = boolean | 'indeterminate';

/** Whether all, some or none of a group of tasks are selected (or have something). */
export function groupCheckState(
    selectedCount: number,
    total: number,
): TTaskSelectionCheckState {
    if (selectedCount === 0 || total === 0) {
        return false;
    }

    return selectedCount >= total ? true : 'indeterminate';
}

const BOX_CLASS_NAME =
    'inline-flex size-4 shrink-0 items-center justify-center rounded-[4.5px] border-[1.5px] transition-colors';

function boxStateClassName(state: TTaskSelectionCheckState): string {
    return state === false
        ? 'border-muted-foreground/45 bg-background'
        : 'border-primary bg-primary text-primary-foreground';
}

function CheckGlyph({ state }: { state: TTaskSelectionCheckState }) {
    if (state === 'indeterminate') {
        return <Minus aria-hidden strokeWidth={3.5} className="size-3" />;
    }

    return state ? (
        <Check aria-hidden strokeWidth={3.5} className="size-3" />
    ) : null;
}

export interface ITaskSelectionCheckItemProps {
    state: TTaskSelectionCheckState;
    /** `checked` is true to give it to every task, false to take it off all. */
    onToggle(checked: boolean): void;
    children: ReactNode;
}

/**
 * A menu row with a checkbox at its end: checked when every selected task
 * has it, a dash when some do. The menu stays open, so you can pick several.
 */
export function TaskSelectionCheckItem({
    state,
    onToggle,
    children,
}: ITaskSelectionCheckItemProps) {
    return (
        <DropdownMenuItem
            role="menuitemcheckbox"
            aria-checked={state === 'indeterminate' ? 'mixed' : state}
            onSelect={(event) => {
                event.preventDefault();
                onToggle(state !== true);
            }}
        >
            {children}
            <span
                aria-hidden
                className={cn(BOX_CLASS_NAME, boxStateClassName(state))}
            >
                <CheckGlyph state={state} />
            </span>
        </DropdownMenuItem>
    );
}

export interface ITaskSelectionCheckboxProps {
    state: TTaskSelectionCheckState;
    label: string;
    /** `shiftKey` is set for a Shift-click, which selects a range. */
    onToggle(options: { shiftKey: boolean }): void;
    disabled?: boolean;
    className?: string;
}

/**
 * The 16px checkbox the list selects tasks with. Its clicks and keys stay
 * here, so they never open the task or start a drag.
 */
export function TaskSelectionCheckbox({
    state,
    label,
    onToggle,
    disabled = false,
    className,
}: ITaskSelectionCheckboxProps) {
    const handleClick = (event: MouseEvent<HTMLButtonElement>): void => {
        event.preventDefault();
        event.stopPropagation();
        onToggle({ shiftKey: event.shiftKey });
    };

    return (
        <CheckboxPrimitive.Root
            checked={state}
            aria-label={label}
            disabled={disabled}
            onClick={handleClick}
            onPointerDown={(event) => event.stopPropagation()}
            onKeyDown={(event) => event.stopPropagation()}
            className={cn(
                'group/check inline-flex size-7 shrink-0 items-center justify-center rounded-md outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-40',
                className,
            )}
        >
            <span
                className={cn(
                    BOX_CLASS_NAME,
                    boxStateClassName(state),
                    state === false &&
                        'group-hover/check:border-muted-foreground',
                )}
            >
                <CheckGlyph state={state} />
            </span>
        </CheckboxPrimitive.Root>
    );
}

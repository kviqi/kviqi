import { Star } from 'lucide-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export interface IContainerViewTabProps {
    label: string;
    icon: ReactNode;
    selected: boolean;
    isDefault?: boolean;
    onSelect(): void;
    /** Built-in views can be made the default for everyone. */
    onToggleDefault?(): void;
    /** A saved view's edit and delete menu. */
    menu?: ReactNode;
}

const SEGMENT_ACTION_CLASS_NAME =
    'rounded-[5px] p-0.5 outline-none focus-visible:ring-2 focus-visible:ring-ring';

/** One segment of the view switcher, with its star or menu beside the label. */
export function ContainerViewTab({
    label,
    icon,
    selected,
    isDefault = false,
    onSelect,
    onToggleDefault,
    menu,
}: IContainerViewTabProps) {
    return (
        <div
            className={cn(
                'group flex h-7 shrink-0 items-center rounded-[7px] transition-colors',
                selected
                    ? 'bg-background text-foreground shadow-xs'
                    : 'text-muted-foreground hover:text-foreground',
            )}
        >
            <button
                type="button"
                role="tab"
                aria-selected={selected}
                onClick={onSelect}
                className={cn(
                    'flex h-full items-center gap-1.5 rounded-[7px] pr-1.5 pl-3 text-[13.5px] outline-none focus-visible:ring-2 focus-visible:ring-ring',
                    selected ? 'font-semibold' : 'font-medium',
                    !onToggleDefault && !menu && 'pr-3',
                )}
            >
                <span aria-hidden className="[&_svg]:size-3.5">
                    {icon}
                </span>
                <span className="max-w-40 truncate">{label}</span>
            </button>
            {onToggleDefault ? (
                <button
                    type="button"
                    className={cn(
                        SEGMENT_ACTION_CLASS_NAME,
                        'mr-1.5',
                        isDefault
                            ? 'text-foreground/70'
                            : 'text-muted-foreground/60 hover:text-foreground',
                        !isDefault && !selected && 'reveal-on-hover',
                    )}
                    aria-label={
                        isDefault
                            ? `${label} is the default view`
                            : `Make ${label} the default view for everyone`
                    }
                    aria-pressed={isDefault}
                    onClick={onToggleDefault}
                >
                    <Star
                        className={cn('size-3', isDefault && 'fill-current')}
                    />
                </button>
            ) : null}
            {menu ? (
                <div
                    className={cn('mr-1 flex', !selected && 'reveal-on-hover')}
                >
                    {menu}
                </div>
            ) : null}
        </div>
    );
}

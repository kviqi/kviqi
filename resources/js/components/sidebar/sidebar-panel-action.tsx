import type { LucideIcon } from 'lucide-react';
/** The look of a square action button in a panel header. */
export const SIDEBAR_PANEL_ACTION_CLASS =
    'flex size-11 shrink-0 items-center justify-center rounded-lg border border-sidebar-border bg-sidebar-control text-sidebar-strong transition-colors hover:bg-sidebar-hover focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 data-[state=open]:bg-sidebar-hover md:size-9';

export interface ISidebarPanelActionProps {
    /** The accessible name and tooltip. */
    label: string;
    icon: LucideIcon;
    onClick(): void;
    disabled?: boolean;
}

/** An icon button in a panel header, such as "New chat" or "+". */
export function SidebarPanelAction({
    label,
    icon: Icon,
    onClick,
    disabled = false,
}: ISidebarPanelActionProps) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            aria-label={label}
            title={label}
            className={SIDEBAR_PANEL_ACTION_CLASS}
        >
            <Icon className="size-[18px]" strokeWidth={2} aria-hidden />
        </button>
    );
}

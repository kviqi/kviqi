import type { ReactNode } from 'react';

export interface ISidebarPanelHeaderProps {
    /** The section's name, or a control that shows it (the workspace menu). */
    title: ReactNode;
    /** A button on the right, such as "+" or "New chat". */
    action?: ReactNode;
    /** Said to screen readers below the title. */
    description?: string;
}

/**
 * The top of a section panel: the section's name in 18px bold and an
 * optional action, so every section starts the same way.
 */
export function SidebarPanelHeader({
    title,
    action,
    description,
}: ISidebarPanelHeaderProps) {
    return (
        <div className="flex items-center justify-between gap-3 px-3.5 pt-4 pb-2.5">
            <div className="flex min-h-11 min-w-0 flex-col justify-center md:min-h-9">
                {typeof title === 'string' ? (
                    <h2 className="truncate pl-1 text-lg leading-tight font-bold text-sidebar-strong">
                        {title}
                    </h2>
                ) : (
                    title
                )}
                {description ? <p className="sr-only">{description}</p> : null}
            </div>
            {action}
        </div>
    );
}

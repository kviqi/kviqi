import type { ReactNode } from 'react';

export interface ISettingsPageHeaderProps {
    title: string;
    description: string;
    /** The page's one primary action, such as "Add repository". */
    action?: ReactNode;
}

/** A settings page's own title and what it is for. */
export function SettingsPageHeader({
    title,
    description,
    action,
}: ISettingsPageHeaderProps) {
    return (
        <header className="flex items-start gap-4 pb-0.5">
            <div className="min-w-0 flex-1">
                <h1 className="text-[22px] leading-tight font-bold">{title}</h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    {description}
                </p>
            </div>
            {action ? <div className="shrink-0">{action}</div> : null}
        </header>
    );
}

export interface ISidebarPanelSearchProps {
    value: string;
    onChange(value: string): void;
    /** The accessible name and placeholder, such as "Find a project". */
    label: string;
}

/** The filter field under a panel's header. */
export function SidebarPanelSearch({
    value,
    onChange,
    label,
}: ISidebarPanelSearchProps) {
    return (
        <div className="px-3.5 pb-2.5">
            <input
                type="search"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-label={label}
                placeholder={label}
                className="h-11 w-full rounded-lg border border-sidebar-border bg-sidebar-control px-3 text-sm text-sidebar-strong placeholder:text-sidebar-muted focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none md:h-[34px]"
            />
        </div>
    );
}

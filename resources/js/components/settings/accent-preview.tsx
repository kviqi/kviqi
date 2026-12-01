/**
 * A small live sample of the current accent: the active place in the navy
 * panel, a primary button and a focused field.
 */
export function AccentPreview() {
    return (
        <div
            aria-hidden
            className="mt-3.5 flex w-max max-w-full flex-wrap items-center gap-2.5 rounded-[10px] border bg-muted/50 p-2.5"
        >
            <span className="flex h-[30px] items-center rounded-[7px] bg-sidebar px-2.5">
                <span className="inline-flex h-[22px] items-center gap-[7px] rounded-[5px] bg-sidebar-primary px-2 text-[12.5px] font-semibold text-sidebar-primary-foreground">
                    <span className="size-[7px] rounded-[2px] bg-warning" />
                    Website relaunch
                </span>
            </span>
            <span className="inline-flex h-[30px] items-center rounded-[7px] bg-primary px-3 text-[13px] font-semibold text-primary-foreground">
                New task
            </span>
            <span className="inline-flex h-[30px] items-center rounded-[7px] border border-ring bg-background px-3 text-[13px] text-muted-foreground ring-[3px] ring-ring/20">
                Focused field
            </span>
        </div>
    );
}

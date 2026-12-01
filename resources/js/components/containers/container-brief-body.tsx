type TContainerBrief = App.Actions.ContainerBrief.Data.ContainerBriefData;
type TContainerBriefItem =
    App.Actions.ContainerBrief.Data.ContainerBriefItemData;

export function briefHasDetails(brief: TContainerBrief): boolean {
    return (
        brief.finished.length +
            brief.in_progress.length +
            brief.unfinished.length +
            brief.needs_action.length >
        0
    );
}

export function formatBriefTime(value: string | null): string | null {
    if (value === null || value === '') {
        return null;
    }

    return new Date(value).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}

export function BriefMeta({ brief }: { brief: TContainerBrief }) {
    const when = formatBriefTime(brief.ran_at ?? brief.created_at);

    return (
        <p className="text-xs text-muted-foreground">
            Requested by {brief.requested_by_name}
            {when ? ` · ${when}` : null}
        </p>
    );
}

export function BriefBody({ brief }: { brief: TContainerBrief }) {
    return (
        <div className="space-y-4">
            {brief.focus ? (
                <p className="text-sm text-foreground">{brief.focus}</p>
            ) : null}
            <BriefList title="Finished" items={brief.finished} />
            <BriefList title="In progress" items={brief.in_progress} />
            <BriefList title="Not finished" items={brief.unfinished} />
            <BriefList title="Needs a response" items={brief.needs_action} />
        </div>
    );
}

function BriefList({
    title,
    items,
}: {
    title: string;
    items: TContainerBriefItem[];
}) {
    if (items.length === 0) {
        return null;
    }

    return (
        <div className="space-y-1">
            <h3 className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {title}
            </h3>
            <ul className="space-y-1">
                {items.map((item, index) => (
                    <li key={`${title}-${index}`} className="text-sm">
                        <span className="font-medium text-foreground">
                            {item.title}
                        </span>
                        {item.detail ? (
                            <span className="text-muted-foreground">
                                {' '}
                                — {item.detail}
                            </span>
                        ) : null}
                    </li>
                ))}
            </ul>
        </div>
    );
}

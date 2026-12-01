import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';

export interface IForYouDetailBarProps {
    project: string | null;
    title: string | null;
    openHref: string | null;
    openLabel: string;
}

/** The detail pane's top line: where the item lives, and a link to it. */
export function ForYouDetailBar({
    project,
    title,
    openHref,
    openLabel,
}: IForYouDetailBarProps) {
    return (
        <div className="flex min-h-12 items-center gap-2 border-b px-5 py-2 text-xs text-muted-foreground">
            <span className="flex min-w-0 items-center gap-1.5">
                {project ? (
                    <span className="shrink-0 whitespace-nowrap">
                        {project}
                    </span>
                ) : null}
                {project && title ? <span aria-hidden>/</span> : null}
                {title ? <span className="truncate">{title}</span> : null}
            </span>
            {openHref ? (
                <Link
                    href={openHref}
                    className="ml-auto inline-flex min-h-11 shrink-0 items-center gap-1 rounded-md px-1 text-[13px] font-medium text-primary hover:underline md:min-h-8"
                >
                    {openLabel}
                    <ArrowUpRight className="size-3.5" aria-hidden />
                </Link>
            ) : null}
        </div>
    );
}

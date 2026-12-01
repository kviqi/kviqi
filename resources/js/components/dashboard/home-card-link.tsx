import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';

export type THomeCardLinkProps = Omit<InertiaLinkProps, 'className'>;

/** A small accent link in a Home card's title row, such as "All todos". */
export function HomeCardLink(props: THomeCardLinkProps) {
    return (
        <Link
            prefetch
            {...props}
            className="inline-flex min-h-11 items-center rounded-sm text-[13px] font-semibold text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none md:min-h-0"
        />
    );
}

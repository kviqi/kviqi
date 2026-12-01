import { initialsToneClass } from '@/lib/avatar-tone';
import { cn } from '@/lib/utils';

export interface IContainerDotProps {
    publicId: string;
    className?: string;
}

/** A project's or sprint's own color, as a small rounded square. Decorative. */
export function ContainerDot({ publicId, className }: IContainerDotProps) {
    return (
        <span
            aria-hidden
            className={cn(
                'size-[9px] shrink-0 rounded-[3px]',
                initialsToneClass(publicId),
                className,
            )}
        />
    );
}

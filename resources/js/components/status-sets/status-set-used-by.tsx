import { ContainerDot } from '@/components/containers/container-dot';
import type { TStatusSetData } from '@/components/status-sets/types';

export interface IStatusSetUsedByProps {
    containers: TStatusSetData['containers'];
}

/** "Used by" and a chip for each container, with its color dot. */
export function StatusSetUsedBy({ containers }: IStatusSetUsedByProps) {
    return (
        <div className="flex flex-wrap items-center gap-1.5 text-[13px] text-muted-foreground">
            {containers.length === 0 ? (
                <span>Not used by any project yet</span>
            ) : (
                <>
                    <span>Used by</span>
                    {containers.map((container) => (
                        <span
                            key={container.public_id}
                            className="inline-flex max-w-full items-center gap-1.5 rounded-md bg-muted px-2 py-0.5 text-foreground"
                        >
                            <ContainerDot publicId={container.public_id} />
                            <span className="truncate">{container.name}</span>
                            {container.is_ended ? (
                                <span className="text-muted-foreground">
                                    · ended
                                </span>
                            ) : null}
                        </span>
                    ))}
                </>
            )}
        </div>
    );
}

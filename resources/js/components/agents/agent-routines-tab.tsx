import { Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useEffect, useRef } from 'react';
import { PageCard } from '@/components/page-card';
import { RoutineList } from '@/components/routines/routine-list';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { TAgentData } from '@/lib/agent-kinds';
import { index as routinesIndex } from '@/routes/routines';

type TRoutineData = App.Actions.Routine.Data.RoutineData;

export interface IAgentRoutinesTabProps {
    agent: TAgentData;
    /** Undefined until loaded, which the tab starts as it opens. */
    routines: TRoutineData[] | undefined;
}

/**
 * An agent's Routines tab: the routines that use it and you may see, loaded
 * when the tab opens, with a skeleton meanwhile.
 */
export function AgentRoutinesTab({ agent, routines }: IAgentRoutinesTabProps) {
    const isLoading = useRef(false);
    const showsOwner = (routines ?? []).some((routine) => !routine.is_own);

    useEffect(() => {
        if (routines !== undefined || isLoading.current) {
            return;
        }

        isLoading.current = true;
        router.reload({
            only: ['routines'],
            onFinish: () => {
                isLoading.current = false;
            },
        });
    }, [routines]);

    return (
        <PageCard
            title="Routines"
            note={`Jobs ${agent.name} does by itself on a schedule`}
            className="px-2 pt-4 pb-2"
            headerClassName="px-2.5 pb-2"
            aside={
                agent.is_usable ? (
                    <Button
                        asChild
                        variant="outline"
                        size="sm"
                        className="h-11 md:h-8"
                    >
                        <Link
                            href={routinesIndex({
                                query: { new: 1, agent: agent.public_id },
                            })}
                        >
                            <Plus aria-hidden />
                            New routine
                        </Link>
                    </Button>
                ) : null
            }
        >
            {routines === undefined ? (
                <div
                    aria-busy
                    aria-label="Loading routines"
                    className="grid gap-2 px-2.5 py-2"
                >
                    <Skeleton className="h-11 w-full" />
                    <Skeleton className="h-11 w-full" />
                </div>
            ) : routines.length === 0 ? (
                <p className="px-2.5 py-3 text-sm text-muted-foreground">
                    No routines use {agent.name} yet. A routine has it do a job
                    on a schedule, like a status report every Friday.
                </p>
            ) : (
                <RoutineList
                    routines={routines}
                    showsOwner={showsOwner}
                    aria-label={`Routines that use ${agent.name}`}
                />
            )}
        </PageCard>
    );
}

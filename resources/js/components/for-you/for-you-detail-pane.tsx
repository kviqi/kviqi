import { ForYouDetail } from '@/components/for-you/for-you-detail';
import type { IForYouDetailProps } from '@/components/for-you/for-you-detail';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useIsWideScreen } from '@/hooks/use-is-wide-screen';

export interface IForYouDetailPaneProps extends IForYouDetailProps {
    onClose(): void;
}

/**
 * Where the open row shows: a pane beside the list on wide screens, a sheet
 * over it on narrow ones.
 */
export function ForYouDetailPane({
    onClose,
    ...detailProps
}: IForYouDetailPaneProps) {
    const isWide = useIsWideScreen();

    if (isWide) {
        return (
            <aside
                aria-label="Open item"
                className="sticky top-0 max-h-[calc(100dvh-3.5rem)] w-[420px] shrink-0 self-start overflow-y-auto border-l bg-muted/30 xl:w-[460px]"
            >
                <ForYouDetail {...detailProps} />
            </aside>
        );
    }

    return (
        <Sheet
            open={detailProps.selected !== null}
            onOpenChange={(open) => {
                if (!open) {
                    onClose();
                }
            }}
        >
            <SheetContent className="w-full gap-0 overflow-y-auto p-0 sm:max-w-lg">
                <SheetTitle className="sr-only">Open item</SheetTitle>
                <SheetDescription className="sr-only">
                    The item in full, and its todo.
                </SheetDescription>
                <ForYouDetail {...detailProps} />
            </SheetContent>
        </Sheet>
    );
}

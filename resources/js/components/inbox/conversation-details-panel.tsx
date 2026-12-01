import { X } from 'lucide-react';
import { ConversationDetails } from '@/components/inbox/conversation-details';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import type { TAgentData } from '@/lib/agent-kinds';
import type { TConversationData } from '@/lib/conversation-helpers';

export interface IConversationDetailsPanelProps {
    conversation: TConversationData;
    agent: TAgentData | null;
    /** The panel beside the chat, on wide screens. */
    isPanelOpen: boolean;
    onClosePanel(): void;
    /** The sheet over the chat, on narrower screens. */
    isSheetOpen: boolean;
    onSheetOpenChange(open: boolean): void;
}

/**
 * A conversation's details: a closable panel beside the chat on wide
 * screens, a sheet on narrower ones.
 */
export function ConversationDetailsPanel({
    conversation,
    agent,
    isPanelOpen,
    onClosePanel,
    isSheetOpen,
    onSheetOpenChange,
}: IConversationDetailsPanelProps) {
    return (
        <>
            {isPanelOpen ? (
                <aside
                    aria-label="Details"
                    className="hidden w-[300px] shrink-0 flex-col border-l border-border bg-background xl:flex"
                >
                    <div className="flex min-h-16 items-center justify-between gap-2 border-b border-border px-4">
                        <h2 className="text-base font-bold">Details</h2>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={onClosePanel}
                            aria-label="Close details"
                        >
                            <X />
                        </Button>
                    </div>
                    <div className="flex-1 overflow-y-auto p-4">
                        <ConversationDetails
                            conversation={conversation}
                            agent={agent}
                        />
                    </div>
                </aside>
            ) : null}
            <Sheet open={isSheetOpen} onOpenChange={onSheetOpenChange}>
                <SheetContent className="w-full overflow-y-auto sm:max-w-sm xl:hidden">
                    <SheetHeader>
                        <SheetTitle>Details</SheetTitle>
                        <SheetDescription className="sr-only">
                            Who is in this conversation.
                        </SheetDescription>
                    </SheetHeader>
                    <div className="px-4 pb-4">
                        <ConversationDetails
                            conversation={conversation}
                            agent={agent}
                        />
                    </div>
                </SheetContent>
            </Sheet>
        </>
    );
}

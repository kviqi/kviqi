import { useState } from 'react';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { BETA_NOTICE } from '@/lib/beta-notice';

/**
 * A small "Beta" under the rail's logo, which says what that means when hovered, focused or
 * tapped. Tapping opens it too, since a phone has no hover.
 */
export function BetaRailBadge() {
    const [isOpen, setIsOpen] = useState(false);

    return (
        <Tooltip open={isOpen} onOpenChange={setIsOpen}>
            <TooltipTrigger asChild>
                <button
                    type="button"
                    onClick={() => setIsOpen(true)}
                    className="-mt-2 mb-2.5 rounded-sm px-1 text-[10px] font-bold tracking-wider uppercase focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none"
                >
                    Beta
                </button>
            </TooltipTrigger>
            <TooltipContent side="right" className="max-w-64">
                {BETA_NOTICE}
            </TooltipContent>
        </Tooltip>
    );
}

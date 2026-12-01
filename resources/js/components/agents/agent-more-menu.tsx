import { MoreHorizontal, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export interface IAgentMoreMenuProps {
    agentName: string;
    onDelete(): void;
}

/** The "…" menu in an agent's page header. */
export function AgentMoreMenu({ agentName, onDelete }: IAgentMoreMenuProps) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label={`More for ${agentName}`}
                    className="size-11 md:size-9"
                >
                    <MoreHorizontal aria-hidden />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-44">
                <DropdownMenuItem variant="destructive" onSelect={onDelete}>
                    <Trash2 aria-hidden />
                    Delete agent
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

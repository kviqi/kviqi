import { AlarmClock, CalendarClock, Undo2 } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { ForYouIconButton } from '@/components/for-you/for-you-icon-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { forYouRemindPresets } from '@/lib/for-you';

export interface IForYouRemindMenuProps {
    onPick(at: Date): void;
    /** Brings a row that is put off back now; shown only when it is. */
    onBringBack?(): void;
    /** Label for the bring-back item (defaults to inbox wording). */
    bringBackLabel?: string;
}

/**
 * "Remind me later": in an hour, 15:00 today, 8:00 tomorrow, each with when it
 * goes off, or a date and time you pick.
 */
export function ForYouRemindMenu({
    onPick,
    onBringBack,
    bringBackLabel = 'Back to the inbox now',
}: IForYouRemindMenuProps) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [menuNow, setMenuNow] = useState<Date>(() => new Date());
    const [isPicking, setIsPicking] = useState(false);
    const [picked, setPicked] = useState('');
    const pickId = useId();
    const pickedDate = picked ? new Date(picked) : null;
    const isValidPicked =
        pickedDate !== null && !Number.isNaN(pickedDate.getTime());
    const canSet = isValidPicked && pickedDate > new Date();

    const handleMenuOpenChange = (open: boolean): void => {
        setMenuOpen(open);

        if (open) {
            setMenuNow(new Date());
        }
    };

    const submit = (event: FormEvent): void => {
        event.preventDefault();

        if (isValidPicked && pickedDate > new Date()) {
            onPick(pickedDate);
            setIsPicking(false);
            setPicked('');
        }
    };

    return (
        <>
            <DropdownMenu open={menuOpen} onOpenChange={handleMenuOpenChange}>
                <DropdownMenuTrigger asChild>
                    <ForYouIconButton
                        icon={AlarmClock}
                        label="Remind me later"
                    />
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="w-60">
                    <DropdownMenuLabel>Remind me</DropdownMenuLabel>
                    {forYouRemindPresets(menuNow).map((preset) => (
                        <DropdownMenuItem
                            key={preset.label}
                            onSelect={() => onPick(preset.at)}
                            className="min-h-11 justify-between gap-6 md:min-h-9"
                        >
                            <span>{preset.label}</span>
                            <span className="text-xs text-muted-foreground">
                                {preset.hint}
                            </span>
                        </DropdownMenuItem>
                    ))}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        onSelect={() => setIsPicking(true)}
                        className="min-h-11 md:min-h-9"
                    >
                        <CalendarClock aria-hidden />
                        Pick a date and time…
                    </DropdownMenuItem>
                    {onBringBack ? (
                        <DropdownMenuItem
                            onSelect={onBringBack}
                            className="min-h-11 md:min-h-9"
                        >
                            <Undo2 aria-hidden />
                            {bringBackLabel}
                        </DropdownMenuItem>
                    ) : null}
                </DropdownMenuContent>
            </DropdownMenu>
            <Dialog open={isPicking} onOpenChange={setIsPicking}>
                <DialogContent className="sm:max-w-sm">
                    <form onSubmit={submit} className="flex flex-col gap-4">
                        <DialogHeader>
                            <DialogTitle>Remind me</DialogTitle>
                            <DialogDescription>
                                It waits under Later and comes back as new then.
                            </DialogDescription>
                        </DialogHeader>
                        <div className="flex flex-col gap-2">
                            <Label htmlFor={pickId}>Date and time</Label>
                            <Input
                                id={pickId}
                                type="datetime-local"
                                value={picked}
                                onChange={(event) =>
                                    setPicked(event.target.value)
                                }
                                className="h-10"
                                autoFocus
                            />
                        </div>
                        <DialogFooter>
                            <Button type="submit" disabled={!canSet}>
                                Remind me
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}

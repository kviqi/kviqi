import { Search } from 'lucide-react';
import type { KeyboardEvent } from 'react';
import { Input } from '@/components/ui/input';

export interface IDialogSearchInputProps {
    value: string;
    onChange(value: string): void;
    /** The accessible name and placeholder, such as "Search channels". */
    label: string;
    /** Enter picks the first match, where a dialog offers one. */
    onEnter?(): void;
    /** On by default, as at the top of a dialog; off on a page. */
    autoFocus?: boolean;
}

/** A search field with a magnifier, at the top of a picker dialog. */
export function DialogSearchInput({
    value,
    onChange,
    label,
    onEnter,
    autoFocus = true,
}: IDialogSearchInputProps) {
    const handleKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
        if (event.key === 'Enter' && onEnter) {
            event.preventDefault();
            onEnter();
        }
    };

    return (
        <div className="relative">
            <Search
                aria-hidden
                className="pointer-events-none absolute top-1/2 left-3 size-[15px] -translate-y-1/2 text-muted-foreground"
            />
            <Input
                type="search"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                onKeyDown={handleKeyDown}
                aria-label={label}
                placeholder={label}
                autoFocus={autoFocus}
                autoComplete="off"
                className="h-11 rounded-lg pl-9 sm:h-[38px]"
            />
        </div>
    );
}

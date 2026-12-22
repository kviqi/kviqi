import { Search } from 'lucide-react';
import type { ChangeEvent, KeyboardEvent, Ref } from 'react';
import { Input } from '@/components/ui/input';

export interface ITopBarSearchFieldProps {
    inputId: string;
    listboxId: string;
    inputRef: Ref<HTMLInputElement>;
    autoFocus: boolean;
    query: string;
    canShowPanel: boolean;
    activeIndex: number;
    onChange(event: ChangeEvent<HTMLInputElement>): void;
    onFocus(): void;
    onKeyDown(event: KeyboardEvent<HTMLInputElement>): void;
}

export function TopBarSearchField({
    inputId,
    listboxId,
    inputRef,
    autoFocus,
    query,
    canShowPanel,
    activeIndex,
    onChange,
    onFocus,
    onKeyDown,
}: ITopBarSearchFieldProps) {
    return (
        <>
            <label htmlFor={inputId} className="sr-only">
                Search tasks, containers, comments, and todos
            </label>
            <div className="relative">
                <Search
                    className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden
                />
                <Input
                    ref={inputRef}
                    id={inputId}
                    type="search"
                    autoFocus={autoFocus}
                    value={query}
                    onChange={onChange}
                    onFocus={onFocus}
                    onKeyDown={onKeyDown}
                    placeholder="Search…"
                    autoComplete="off"
                    role="combobox"
                    aria-expanded={canShowPanel}
                    aria-controls={listboxId}
                    aria-autocomplete="list"
                    aria-activedescendant={
                        canShowPanel && activeIndex >= 0
                            ? `${listboxId}-option-${activeIndex}`
                            : undefined
                    }
                    className="h-9 pl-8 text-sm"
                />
            </div>
        </>
    );
}

import type { ComponentProps } from 'react';
import { Input } from '@/components/ui/input';

/**
 * A field inside a dropdown menu, such as a search or a date. Its keys type
 * into it instead of moving through the menu; Esc still closes the menu.
 */
export function MenuInput({ onKeyDown, ...props }: ComponentProps<'input'>) {
    return (
        <Input
            {...props}
            onKeyDown={(event) => {
                onKeyDown?.(event);

                if (event.key !== 'Escape') {
                    event.stopPropagation();
                }
            }}
        />
    );
}

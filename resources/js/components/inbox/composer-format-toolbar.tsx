import { Bold, Code, Italic, Link2, List } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { RefObject } from 'react';

export interface IComposerFormatToolbarProps {
    textareaRef: RefObject<HTMLTextAreaElement | null>;
}

interface IFormat {
    label: string;
    icon: LucideIcon;
    before: string;
    after: string;
    /** Used when nothing is selected. */
    placeholder: string;
    /** Prefixes every selected line instead of wrapping the selection. */
    perLine?: boolean;
}

const FORMATS: IFormat[] = [
    {
        label: 'Bold',
        icon: Bold,
        before: '**',
        after: '**',
        placeholder: 'bold text',
    },
    {
        label: 'Italic',
        icon: Italic,
        before: '_',
        after: '_',
        placeholder: 'italic text',
    },
    {
        label: 'Link',
        icon: Link2,
        before: '[',
        after: '](https://)',
        placeholder: 'link text',
    },
    {
        label: 'List',
        icon: List,
        before: '- ',
        after: '',
        placeholder: 'item',
        perLine: true,
    },
    { label: 'Code', icon: Code, before: '`', after: '`', placeholder: 'code' },
];

/** Wraps the selection in Markdown, which messages show formatted. */
function applyFormat(textarea: HTMLTextAreaElement, format: IFormat): void {
    const { selectionStart: start, selectionEnd: end, value } = textarea;
    const selected = value.slice(start, end) || format.placeholder;
    const inner = format.perLine
        ? selected
              .split('\n')
              .map((line) => `${format.before}${line}`)
              .join('\n')
        : selected;
    const replacement = format.perLine
        ? inner
        : `${format.before}${inner}${format.after}`;

    textarea.focus();
    textarea.setRangeText(replacement, start, end, 'end');

    if (!format.perLine) {
        const innerStart = start + format.before.length;
        textarea.setSelectionRange(innerStart, innerStart + inner.length);
    }
}

/**
 * Bold, italic, link, list and code buttons above the reply box.
 */
export function ComposerFormatToolbar({
    textareaRef,
}: IComposerFormatToolbarProps) {
    return (
        <div
            role="toolbar"
            aria-label="Formatting"
            className="flex gap-0.5 border-b border-border bg-muted px-1.5 py-1 max-md:hidden"
        >
            {FORMATS.map((format) => (
                <button
                    key={format.label}
                    type="button"
                    aria-label={format.label}
                    title={format.label}
                    onMouseDown={(event) => event.preventDefault()}
                    onClick={() => {
                        if (textareaRef.current !== null) {
                            applyFormat(textareaRef.current, format);
                        }
                    }}
                    className="flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-background hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <format.icon className="size-4" aria-hidden />
                </button>
            ))}
        </div>
    );
}

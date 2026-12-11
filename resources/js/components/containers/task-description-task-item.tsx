import { Children, isValidElement } from 'react';
import type { ReactNode } from 'react';
import type { ExtraProps } from 'react-markdown';
import { cn } from '@/lib/utils';

type TMarkdownElement = NonNullable<ExtraProps['node']>;

export interface ITaskDescriptionTaskItemProps {
    children?: ReactNode;
    node?: TMarkdownElement;
}

/**
 * One checklist item in rendered markdown. The checkbox hangs in the left gutter
 * beside the first line, and a checked item's own text is struck through, while
 * any list nested under it keeps its own look.
 */
export function TaskDescriptionTaskItem({
    children,
    node,
}: ITaskDescriptionTaskItemProps) {
    const parts = Children.toArray(children);
    const nestedListIndex = parts.findIndex(isNestedList);
    const ownTextEnd = nestedListIndex === -1 ? parts.length : nestedListIndex;

    return (
        <li className="relative pl-5.5 text-foreground">
            <div
                className={cn(
                    isChecked(node) && 'text-muted-foreground line-through',
                )}
            >
                {parts.slice(0, ownTextEnd)}
            </div>
            {parts.slice(ownTextEnd)}
        </li>
    );
}

export function TaskDescriptionCheckbox({ checked }: { checked?: boolean }) {
    return (
        <span className="absolute top-0 left-0 flex h-[1lh] items-center">
            <input
                type="checkbox"
                checked={Boolean(checked)}
                disabled
                readOnly
            />
        </span>
    );
}

function isNestedList(part: ReactNode) {
    if (!isValidElement<ExtraProps>(part)) {
        return false;
    }

    const tagName = part.props.node?.tagName;

    return tagName === 'ul' || tagName === 'ol';
}

/**
 * The checkbox is the item's first element, or the first element of its first
 * paragraph when the list has blank lines between items.
 */
function isChecked(item: TMarkdownElement | undefined): boolean {
    const first = firstElementChild(item);
    const checkbox = first?.tagName === 'p' ? firstElementChild(first) : first;

    return (
        checkbox?.tagName === 'input' && checkbox.properties.checked === true
    );
}

function firstElementChild(
    element: TMarkdownElement | undefined,
): TMarkdownElement | undefined {
    return element?.children.find(
        (child): child is TMarkdownElement => child.type === 'element',
    );
}

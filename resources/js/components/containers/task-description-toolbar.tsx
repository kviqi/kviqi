import type { Editor } from '@tiptap/react';
import {
    Bold,
    Code,
    Heading1,
    Heading2,
    Italic,
    ListChecks,
    Strikethrough,
    Underline,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { Toggle } from '@/components/ui/toggle';

export interface ITaskDescriptionToolbarProps {
    editor: Editor | null;
}

export function TaskDescriptionToolbar({
    editor,
}: ITaskDescriptionToolbarProps) {
    const active = useToolbarState(editor);

    return (
        <div className="flex flex-wrap items-center gap-1 border-b border-border px-2 py-1.5">
            <FormatButton
                label="Bold"
                pressed={active.bold}
                onPress={() => editor?.chain().focus().toggleBold().run()}
                disabled={editor === null}
            >
                <Bold />
            </FormatButton>
            <FormatButton
                label="Italic"
                pressed={active.italic}
                onPress={() => editor?.chain().focus().toggleItalic().run()}
                disabled={editor === null}
            >
                <Italic />
            </FormatButton>
            <FormatButton
                label="Underline"
                pressed={active.underline}
                onPress={() => editor?.chain().focus().toggleUnderline().run()}
                disabled={editor === null}
            >
                <Underline />
            </FormatButton>
            <FormatButton
                label="Strikethrough"
                pressed={active.strike}
                onPress={() => editor?.chain().focus().toggleStrike().run()}
                disabled={editor === null}
            >
                <Strikethrough />
            </FormatButton>
            <span className="mx-1 h-5 w-px bg-border" aria-hidden />
            <FormatButton
                label="Heading 1"
                pressed={active.heading1}
                onPress={() =>
                    editor?.chain().focus().toggleHeading({ level: 1 }).run()
                }
                disabled={editor === null}
            >
                <Heading1 />
            </FormatButton>
            <FormatButton
                label="Heading 2"
                pressed={active.heading2}
                onPress={() =>
                    editor?.chain().focus().toggleHeading({ level: 2 }).run()
                }
                disabled={editor === null}
            >
                <Heading2 />
            </FormatButton>
            <span className="mx-1 h-5 w-px bg-border" aria-hidden />
            <FormatButton
                label="Checklist"
                pressed={active.taskList}
                onPress={() => editor?.chain().focus().toggleTaskList().run()}
                disabled={editor === null}
            >
                <ListChecks />
            </FormatButton>
            <FormatButton
                label="Code block"
                pressed={active.codeBlock}
                onPress={() => editor?.chain().focus().toggleCodeBlock().run()}
                disabled={editor === null}
            >
                <Code />
            </FormatButton>
        </div>
    );
}

interface IFormatButtonProps {
    label: string;
    pressed: boolean;
    disabled: boolean;
    onPress(): void;
    children: ReactNode;
}

function useToolbarState(editor: Editor | null): IToolbarState {
    const [active, setActive] = useState<IToolbarState>(() =>
        readToolbarState(editor),
    );

    useEffect(() => {
        if (editor === null) {
            return;
        }

        const update = (): void => {
            setActive((current) => {
                const next = readToolbarState(editor);

                return toolbarStateMatches(current, next) ? current : next;
            });
        };

        editor.on('transaction', update);

        return () => {
            editor.off('transaction', update);
        };
    }, [editor]);

    return active;
}

interface IToolbarState {
    bold: boolean;
    italic: boolean;
    underline: boolean;
    strike: boolean;
    heading1: boolean;
    heading2: boolean;
    taskList: boolean;
    codeBlock: boolean;
}

function readToolbarState(editor: Editor | null): IToolbarState {
    return {
        bold: editor?.isActive('bold') ?? false,
        italic: editor?.isActive('italic') ?? false,
        underline: editor?.isActive('underline') ?? false,
        strike: editor?.isActive('strike') ?? false,
        heading1: editor?.isActive('heading', { level: 1 }) ?? false,
        heading2: editor?.isActive('heading', { level: 2 }) ?? false,
        taskList: editor?.isActive('taskList') ?? false,
        codeBlock: editor?.isActive('codeBlock') ?? false,
    };
}

function toolbarStateMatches(
    current: IToolbarState,
    next: IToolbarState,
): boolean {
    return (Object.keys(current) as Array<keyof IToolbarState>).every(
        (key) => current[key] === next[key],
    );
}

function FormatButton({
    label,
    pressed,
    disabled,
    onPress,
    children,
}: IFormatButtonProps) {
    return (
        <Toggle
            type="button"
            size="sm"
            variant="outline"
            pressed={pressed}
            disabled={disabled}
            aria-label={label}
            title={label}
            onPressedChange={onPress}
        >
            {children}
        </Toggle>
    );
}

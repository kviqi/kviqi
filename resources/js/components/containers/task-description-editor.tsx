import Placeholder from '@tiptap/extension-placeholder';
import TaskItem from '@tiptap/extension-task-item';
import TaskList from '@tiptap/extension-task-list';
import Underline from '@tiptap/extension-underline';
import { Markdown } from '@tiptap/markdown';
import { EditorContent, useEditor } from '@tiptap/react';
import type { Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import { useEffect, useRef, useState } from 'react';
import type { DragEvent as ReactDragEvent } from 'react';
import { toast } from 'sonner';
import { TaskDescriptionToolbar } from '@/components/containers/task-description-toolbar';
import { clipboardImageFiles } from '@/lib/clipboard-files';
import { dragHasFiles, isMarkdownFile } from '@/lib/markdown-file';
import { cn } from '@/lib/utils';

const DescriptionUnderline = Underline.extend({
    renderMarkdown(node, helpers) {
        return `<u>${helpers.renderChildren(node)}</u>`;
    },
});

/**
 * Task items are matched by `data-checked`, because Tiptap's task-item node view
 * does not put `data-type` on its `li`.
 */
const EDITOR_CLASS_NAME = [
    'max-h-80 overflow-y-auto',
    '[&_.ProseMirror_h1]:mb-2 [&_.ProseMirror_h1]:text-lg [&_.ProseMirror_h1]:font-semibold',
    '[&_.ProseMirror_h2]:mb-2 [&_.ProseMirror_h2]:text-base [&_.ProseMirror_h2]:font-semibold',
    '[&_.ProseMirror_p]:my-1',
    '[&_.ProseMirror_ul]:my-1 [&_.ProseMirror_ul]:list-disc [&_.ProseMirror_ul]:pl-5',
    '[&_.ProseMirror_ol]:my-1 [&_.ProseMirror_ol]:list-decimal [&_.ProseMirror_ol]:pl-5',
    '[&_.ProseMirror_ul[data-type=taskList]]:list-none [&_.ProseMirror_ul[data-type=taskList]]:pl-0',
    '[&_.ProseMirror_li[data-checked]]:flex [&_.ProseMirror_li[data-checked]]:gap-2',
    '[&_.ProseMirror_li[data-checked]>label]:flex [&_.ProseMirror_li[data-checked]>label]:h-[1lh] [&_.ProseMirror_li[data-checked]>label]:shrink-0 [&_.ProseMirror_li[data-checked]>label]:items-center',
    '[&_.ProseMirror_li[data-checked]>div]:min-w-0 [&_.ProseMirror_li[data-checked]>div]:flex-1',
    '[&_.ProseMirror_li[data-checked]>div>p]:my-0',
    '[&_.ProseMirror_li[data-checked=true]>div>p]:text-muted-foreground [&_.ProseMirror_li[data-checked=true]>div>p]:line-through',
    '[&_.ProseMirror_:not(pre)>code]:rounded [&_.ProseMirror_:not(pre)>code]:bg-muted [&_.ProseMirror_:not(pre)>code]:px-1 [&_.ProseMirror_:not(pre)>code]:font-mono [&_.ProseMirror_:not(pre)>code]:text-[12.5px]',
    '[&_.ProseMirror_pre]:my-2 [&_.ProseMirror_pre]:overflow-x-auto [&_.ProseMirror_pre]:rounded-md [&_.ProseMirror_pre]:bg-muted [&_.ProseMirror_pre]:p-3 [&_.ProseMirror_pre]:font-mono [&_.ProseMirror_pre]:text-[12.5px]',
    '[&_.ProseMirror_p.is-editor-empty:first-child]:before:pointer-events-none [&_.ProseMirror_p.is-editor-empty:first-child]:before:float-left [&_.ProseMirror_p.is-editor-empty:first-child]:before:h-0 [&_.ProseMirror_p.is-editor-empty:first-child]:before:text-muted-foreground [&_.ProseMirror_p.is-editor-empty:first-child]:before:content-[attr(data-placeholder)]',
].join(' ');

const extensions = [
    StarterKit.configure({
        heading: { levels: [1, 2, 3] },
        underline: false,
    }),
    DescriptionUnderline,
    TaskList,
    TaskItem.configure({ nested: true }),
    Placeholder.configure({
        placeholder: 'Write here, drop a .md file, or paste a screenshot',
    }),
    Markdown.configure({
        markedOptions: { gfm: true },
    }),
];

export interface ITaskDescriptionEditorProps {
    value: string;
    onChange(value: string): void;
    onPasteImages?(files: File[]): void;
    id?: string;
    className?: string;
}

export function TaskDescriptionEditor({
    value,
    onChange,
    onPasteImages,
    id,
    className,
}: ITaskDescriptionEditorProps) {
    const markdownRef = useRef(normalizeMarkdown(value));
    const onPasteImagesRef = useRef(onPasteImages);
    const [isDraggingFile, setIsDraggingFile] = useState(false);

    useEffect(() => {
        onPasteImagesRef.current = onPasteImages;
    });

    const editor = useEditor({
        immediatelyRender: false,
        extensions,
        content: value,
        contentType: 'markdown',
        editorProps: {
            attributes: {
                id: id ?? 'task-description',
                'aria-label': 'Description',
                class: 'min-h-36 px-3 py-2.5 text-[13.5px] leading-relaxed text-foreground outline-none',
            },
            handleDrop(_view, event) {
                return dragHasFiles(event.dataTransfer);
            },
            handlePaste(_view, event) {
                const handleImages = onPasteImagesRef.current;

                if (!handleImages) {
                    return false;
                }

                const images = clipboardImageFiles(event.clipboardData);

                if (images.length === 0) {
                    return false;
                }

                event.preventDefault();
                handleImages(images);

                return true;
            },
        },
        onUpdate: ({ editor: current }) => {
            const next = normalizeMarkdown(current.getMarkdown());

            if (next === markdownRef.current) {
                return;
            }

            markdownRef.current = next;
            onChange(next);
        },
    });

    useEffect(() => {
        const next = normalizeMarkdown(value);

        if (editor === null || next === markdownRef.current) {
            return;
        }

        markdownRef.current = next;
        editor.commands.setContent(value, {
            contentType: 'markdown',
            emitUpdate: false,
        });
    }, [editor, value]);

    const showDropTarget = (event: ReactDragEvent): void => {
        if (!dragHasFiles(event.dataTransfer)) {
            return;
        }

        event.preventDefault();
        setIsDraggingFile(true);
    };

    return (
        <div
            className={cn(
                'overflow-hidden rounded-[7px] border border-border bg-background',
                isDraggingFile && 'ring-2 ring-ring',
                className,
            )}
            onDragEnter={showDropTarget}
            onDragOver={showDropTarget}
            onDragLeave={(event) => {
                const nextTarget = event.relatedTarget;

                if (
                    nextTarget instanceof Node &&
                    event.currentTarget.contains(nextTarget)
                ) {
                    return;
                }

                setIsDraggingFile(false);
            }}
            onDrop={(event) => {
                setIsDraggingFile(false);

                if (importDroppedMarkdown(event.nativeEvent, editor)) {
                    event.preventDefault();
                }
            }}
        >
            <TaskDescriptionToolbar editor={editor} />
            <EditorContent editor={editor} className={EDITOR_CLASS_NAME} />
        </div>
    );
}

function importDroppedMarkdown(
    event: DragEvent,
    editor: Editor | null,
): boolean {
    const files = [...(event.dataTransfer?.files ?? [])];

    if (files.length === 0 || editor === null) {
        return false;
    }

    const file = files.find(isMarkdownFile);

    event.preventDefault();

    if (!file) {
        toast.error('Drop a .md file');

        return true;
    }

    void file.text().then((text) => {
        editor.commands.setContent(text, { contentType: 'markdown' });
        toast.success(`Imported ${file.name}`);
    });

    return true;
}

function normalizeMarkdown(value: string): string {
    return value.replace(/\s+$/, '');
}

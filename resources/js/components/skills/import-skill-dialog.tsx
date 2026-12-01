import { useHttp } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import type { ChangeEvent, DragEvent, FormEvent } from 'react';
import { toast } from 'sonner';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import InputError from '@/components/input-error';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { dragHasFiles, isMarkdownFile } from '@/lib/markdown-file';
import { cn } from '@/lib/utils';
import { importMethod as importSkill } from '@/routes/skills';

type TImportSkillData = App.Actions.Skill.Data.ImportSkillData;
type TImportedSkillData = App.Actions.Skill.Data.ImportedSkillData;

export interface IImportSkillDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The skill read, to look over in the skill form before saving. */
    onImported(imported: TImportedSkillData): void;
}

/**
 * Reads a skill from a dropped SKILL.md, or from a GitHub or skills.sh link,
 * without saving it.
 */
export function ImportSkillDialog({
    open,
    onOpenChange,
    onImported,
}: IImportSkillDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Import a skill</DialogTitle>
                    <DialogDescription>
                        You can look it over and change it before it's saved.
                    </DialogDescription>
                </DialogHeader>
                {open ? (
                    <ImportSkillForm
                        onImported={onImported}
                        onCancel={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

interface IImportSkillFormProps {
    onImported(imported: TImportedSkillData): void;
    onCancel(): void;
}

function ImportSkillForm({ onImported, onCancel }: IImportSkillFormProps) {
    const http = useHttp<TImportSkillData, TImportedSkillData>({
        skill_md: null,
        url: null,
    });
    const [isDragging, setIsDragging] = useState(false);
    const fileInput = useRef<HTMLInputElement>(null);
    const errors = http.errors as Record<string, string | undefined>;

    const read = async (data: TImportSkillData): Promise<void> => {
        http.transform(() => data);

        try {
            onImported(
                await http.post(importSkill.url(), {
                    onHttpException: notifyReadFailed,
                    onNetworkError: notifyReadFailed,
                }),
            );
        } catch {
            // Validation errors show under the fields; other failures were toasted.
        }
    };

    const readFile = async (file: File | undefined): Promise<void> => {
        if (!file) {
            return;
        }

        if (!isMarkdownFile(file)) {
            toast.error('Drop a .md file');

            return;
        }

        await read({ skill_md: await file.text(), url: null });
    };

    const drop = (event: DragEvent): void => {
        event.preventDefault();
        setIsDragging(false);
        void readFile(event.dataTransfer.files[0]);
    };

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        void read({ skill_md: null, url: http.data.url });
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <button
                type="button"
                onClick={() => fileInput.current?.click()}
                onDragOver={(event) => {
                    if (dragHasFiles(event.dataTransfer)) {
                        event.preventDefault();
                        setIsDragging(true);
                    }
                }}
                onDragLeave={(event) => {
                    if (
                        !event.currentTarget.contains(
                            event.relatedTarget as Node | null,
                        )
                    ) {
                        setIsDragging(false);
                    }
                }}
                onDrop={drop}
                className={cn(
                    'flex flex-col items-center gap-2 rounded-lg border border-dashed p-6 text-center text-sm transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                    isDragging
                        ? 'border-primary bg-primary/5'
                        : 'hover:bg-muted',
                )}
            >
                <Upload className="size-5 text-muted-foreground" aria-hidden />
                <span className="font-medium">Drop a SKILL.md here</span>
                <span className="text-muted-foreground">
                    or click to pick one
                </span>
            </button>
            <input
                ref={fileInput}
                type="file"
                accept=".md,.markdown,text/markdown"
                className="hidden"
                onChange={(event: ChangeEvent<HTMLInputElement>) =>
                    void readFile(event.target.files?.[0])
                }
            />
            <InputError message={errors.skill_md} />
            <DialogFormField
                label="Or a link"
                htmlFor="skill-import-url"
                hint="A skill's folder or SKILL.md on GitHub, or its page on skills.sh. Private repositories work when the workspace has a GitHub token."
                error={errors.url}
            >
                <Input
                    id="skill-import-url"
                    value={http.data.url ?? ''}
                    onChange={(event) =>
                        http.setData('url', event.target.value)
                    }
                    placeholder="https://github.com/owner/repo/tree/main/skills/release-notes"
                />
            </DialogFormField>
            <DialogFormFooter
                submitLabel="Read the link"
                processing={http.processing}
                canSubmit={(http.data.url ?? '').trim() !== ''}
                onCancel={onCancel}
            />
        </form>
    );
}

function notifyReadFailed(): void {
    toast.error("Couldn't read the skill. Try again in a moment.");
}

import { useForm } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import { DialogFormField } from '@/components/dialog-form-field';
import { DialogFormFooter } from '@/components/dialog-form-footer';
import InputError from '@/components/input-error';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { update as updateSkill } from '@/routes/skills';

type TSkillData = App.Actions.Skill.Data.SkillData;
type TSaveSkillData = App.Actions.Skill.Data.SaveSkillData;
type TImportedSkillData = App.Actions.Skill.Data.ImportedSkillData;

export interface ISkillFormDialogProps {
    open: boolean;
    onOpenChange(open: boolean): void;
    /** The skill to change, or null to make one. */
    skill: TSkillData | null;
    /** Where a new skill is saved. */
    createUrl: string;
    /** A skill just imported, which a new skill starts as. */
    imported?: TImportedSkillData | null;
}

/** Makes or changes a skill: its name, when to use it, instructions and files. */
export function SkillFormDialog({
    open,
    onOpenChange,
    skill,
    createUrl,
    imported = null,
}: ISkillFormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>
                        {skill ? `Edit ${skill.name}` : 'New skill'}
                    </DialogTitle>
                    <DialogDescription>
                        An agent sees the name and description, and reads the
                        rest when a task needs it.
                    </DialogDescription>
                </DialogHeader>
                {imported?.skipped_files.length ? (
                    <Alert>
                        <AlertDescription>
                            Left out: {imported.skipped_files.join(', ')}.
                            Links, binary files and files over the limits aren't
                            kept.
                        </AlertDescription>
                    </Alert>
                ) : null}
                {open ? (
                    <SkillForm
                        skill={skill}
                        initial={imported?.skill ?? null}
                        createUrl={createUrl}
                        onClose={() => onOpenChange(false)}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

interface ISkillFormProps {
    skill: TSkillData | null;
    initial: TSaveSkillData | null;
    createUrl: string;
    onClose(): void;
}

/** Mounted while the dialog is open, so it starts from the skill as it is. */
function SkillForm({ skill, initial, createUrl, onClose }: ISkillFormProps) {
    const start = skill ?? initial;
    const form = useForm<TSaveSkillData>({
        name: start?.name ?? '',
        description: start?.description ?? '',
        instructions: start?.instructions ?? '',
        files: start?.files ?? [],
    });
    const errors = form.errors as Record<string, string | undefined>;

    const submit = (event: FormEvent): void => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(skill ? 'Skill saved' : 'Skill added');
                onClose();
            },
        };

        if (skill) {
            form.put(updateSkill.url(skill.public_id), options);
        } else {
            form.post(createUrl, options);
        }
    };

    const setFile = (index: number, field: 'path' | 'content', value: string) =>
        form.setData(
            'files',
            form.data.files.map((file, at) =>
                at === index ? { ...file, [field]: value } : file,
            ),
        );

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogFormField
                label="Name"
                htmlFor="skill-name"
                error={errors.name}
            >
                <Input
                    id="skill-name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    placeholder="release-notes"
                    autoComplete="off"
                    className="font-mono"
                />
            </DialogFormField>
            <DialogFormField
                label="When to use it"
                htmlFor="skill-description"
                error={errors.description}
            >
                <Textarea
                    id="skill-description"
                    value={form.data.description}
                    onChange={(event) =>
                        form.setData('description', event.target.value)
                    }
                    placeholder="Use when writing the release notes for a version."
                    rows={2}
                />
            </DialogFormField>
            <DialogFormField
                label="Instructions"
                htmlFor="skill-instructions"
                hint="Markdown: the steps, rules and examples the agent follows."
                error={errors.instructions}
            >
                <Textarea
                    id="skill-instructions"
                    value={form.data.instructions}
                    onChange={(event) =>
                        form.setData('instructions', event.target.value)
                    }
                    rows={10}
                    className="font-mono text-[13px]"
                />
            </DialogFormField>
            <DialogFormField
                label="Reference files"
                htmlFor="skill-add-file"
                hint="Optional. Files beside the instructions, such as a checklist or a template, which the instructions can point to."
                error={errors.files}
            >
                {form.data.files.map((file, index) => (
                    <div
                        key={index}
                        className="grid gap-2 rounded-lg border p-3"
                    >
                        <div className="flex items-center gap-2">
                            <Input
                                aria-label="File path"
                                value={file.path}
                                onChange={(event) =>
                                    setFile(index, 'path', event.target.value)
                                }
                                placeholder="references/checklist.md"
                                className="font-mono"
                            />
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label={`Remove ${file.path || 'file'}`}
                                onClick={() =>
                                    form.setData(
                                        'files',
                                        form.data.files.filter(
                                            (_, at) => at !== index,
                                        ),
                                    )
                                }
                            >
                                <X className="size-4" aria-hidden />
                            </Button>
                        </div>
                        <InputError message={errors[`files.${index}.path`]} />
                        <Textarea
                            aria-label={`Content of ${file.path || 'the file'}`}
                            value={file.content ?? ''}
                            onChange={(event) =>
                                setFile(index, 'content', event.target.value)
                            }
                            rows={4}
                            className="font-mono text-[13px]"
                        />
                        <InputError
                            message={errors[`files.${index}.content`]}
                        />
                    </div>
                ))}
                <Button
                    id="skill-add-file"
                    type="button"
                    variant="outline"
                    className="justify-self-start"
                    onClick={() =>
                        form.setData('files', [
                            ...form.data.files,
                            { path: '', content: '' },
                        ])
                    }
                >
                    <Plus className="size-4" aria-hidden />
                    Add a file
                </Button>
            </DialogFormField>
            <DialogFormFooter
                submitLabel={skill ? 'Save skill' : 'Add skill'}
                processing={form.processing}
                canSubmit
                onCancel={onClose}
            />
        </form>
    );
}

import { router } from '@inertiajs/react';
import { Download, Plus } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmDestructiveDialog } from '@/components/confirm-destructive-dialog';
import { ImportSkillDialog } from '@/components/skills/import-skill-dialog';
import { SkillFormDialog } from '@/components/skills/skill-form-dialog';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { destroy as destroySkill } from '@/routes/skills';

type TSkillData = App.Actions.Skill.Data.SkillData;
type TImportedSkillData = App.Actions.Skill.Data.ImportedSkillData;

export interface ISkillListProps {
    skills: TSkillData[];
    /** Where a new skill is saved; without it, there's no "New skill". */
    createUrl?: string;
    emptyText: string;
    /** Narrow, for a card beside the page. */
    compact?: boolean;
}

/**
 * Skills by name, each with when to use it, and a way to add, change or
 * delete one for whoever may.
 */
export function SkillList({
    skills,
    createUrl,
    emptyText,
    compact = false,
}: ISkillListProps) {
    /** The skill being changed, `new` while making one, or null with the form shut. */
    const [formSkill, setFormSkill] = useState<TSkillData | 'new' | null>(null);
    const [imported, setImported] = useState<TImportedSkillData | null>(null);
    const [isImportOpen, setIsImportOpen] = useState(false);
    const [deleting, setDeleting] = useState<TSkillData | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = (): void => {
        if (!deleting) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroySkill.url(deleting.public_id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Skill deleted');
                setDeleting(null);
            },
            onError: () => toast.error('Could not delete the skill'),
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <div className="grid gap-3">
            {skills.length === 0 ? (
                <p
                    className={cn(
                        'text-sm text-muted-foreground',
                        !compact && 'rounded-lg border border-dashed p-6',
                    )}
                >
                    {emptyText}
                </p>
            ) : (
                <ul
                    className={cn(
                        'divide-y divide-border',
                        !compact && 'rounded-lg border',
                    )}
                >
                    {skills.map((skill) => (
                        <li
                            key={skill.public_id}
                            className={cn(
                                'flex items-start gap-3',
                                compact ? 'py-2.5' : 'px-4 py-3',
                            )}
                        >
                            <div className="min-w-0 flex-1">
                                <p className="truncate font-mono text-sm font-medium">
                                    {skill.name}
                                </p>
                                <p className="mt-0.5 line-clamp-2 text-[13px] text-muted-foreground">
                                    {skill.description}
                                </p>
                                {compact || !skill.creator ? null : (
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Added by {skill.creator.name}
                                    </p>
                                )}
                            </div>
                            {skill.can_edit ? (
                                <div className="flex shrink-0 gap-1">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setFormSkill(skill)}
                                    >
                                        Edit
                                        <span className="sr-only">
                                            {' '}
                                            {skill.name}
                                        </span>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="text-destructive"
                                        onClick={() => setDeleting(skill)}
                                    >
                                        Delete
                                        <span className="sr-only">
                                            {' '}
                                            {skill.name}
                                        </span>
                                    </Button>
                                </div>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}

            {createUrl ? (
                <div className="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        onClick={() => setFormSkill('new')}
                    >
                        <Plus className="size-4" aria-hidden />
                        New skill
                    </Button>
                    <Button
                        variant="ghost"
                        onClick={() => setIsImportOpen(true)}
                    >
                        <Download className="size-4" aria-hidden />
                        Import
                    </Button>
                </div>
            ) : null}
            <SkillFormDialog
                open={formSkill !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setFormSkill(null);
                        setImported(null);
                    }
                }}
                skill={formSkill === 'new' ? null : formSkill}
                imported={imported}
                createUrl={createUrl ?? ''}
            />
            <ImportSkillDialog
                open={isImportOpen}
                onOpenChange={setIsImportOpen}
                onImported={(result) => {
                    setImported(result);
                    setIsImportOpen(false);
                    setFormSkill('new');
                }}
            />
            <ConfirmDestructiveDialog
                open={deleting !== null}
                onOpenChange={(open) => (open ? null : setDeleting(null))}
                title={`Delete ${deleting?.name ?? 'this skill'}?`}
                description="Agents stop getting it. This cannot be undone."
                confirmLabel="Delete skill"
                isProcessing={isDeleting}
                onConfirm={handleDelete}
            />
        </div>
    );
}

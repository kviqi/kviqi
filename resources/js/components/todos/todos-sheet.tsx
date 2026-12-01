import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import { TodoRow } from '@/components/todos/todo-row';
import type { TTodoData } from '@/components/todos/todo-row';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { useTodoMutations } from '@/hooks/use-todo-mutations';
import { useTodosList } from '@/hooks/use-todos-list';
import { index as forYouIndex } from '@/routes/for-you';

export interface ITodosSheetProps {
    open: boolean;
    onOpenChange(open: boolean): void;
}

export function TodosSheet({ open, onOpenChange }: ITodosSheetProps) {
    const { todos, isLoading, refetch } = useTodosList(open);
    const [formOpen, setFormOpen] = useState(false);
    const [editingTodo, setEditingTodo] = useState<TTodoData | null>(null);
    const { busyId, toggle, handleMutated } = useTodoMutations({
        onSuccess: () => {
            void refetch();
        },
    });

    const handleOpenCreate = (): void => {
        setEditingTodo(null);
        setFormOpen(true);
    };

    return (
        <>
            <Sheet open={open} onOpenChange={onOpenChange}>
                <SheetContent
                    side="right"
                    className="flex w-full flex-col sm:max-w-md"
                >
                    <SheetHeader>
                        <SheetTitle>Todos</SheetTitle>
                        <SheetDescription className="flex items-center justify-between gap-2">
                            <span>Your next personal todos.</span>
                            <Link
                                href={forYouIndex()}
                                className="text-sm font-medium text-foreground underline-offset-4 hover:underline"
                                onClick={() => onOpenChange(false)}
                            >
                                Open full page
                            </Link>
                        </SheetDescription>
                    </SheetHeader>

                    <div className="mt-4 flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto px-1 pb-4">
                        {isLoading ? (
                            <>
                                <Skeleton className="h-16 w-full" />
                                <Skeleton className="h-16 w-full" />
                                <Skeleton className="h-16 w-full" />
                            </>
                        ) : todos.length === 0 ? (
                            <div className="rounded-lg border border-dashed border-border p-6 text-center">
                                <p className="text-sm text-muted-foreground">
                                    No open todos. Add one or enjoy the calm.
                                </p>
                                <Button
                                    className="mt-4"
                                    size="sm"
                                    onClick={handleOpenCreate}
                                >
                                    <Plus className="size-4" />
                                    Add todo
                                </Button>
                            </div>
                        ) : (
                            <ul className="space-y-0.5">
                                {todos.map((todo) => (
                                    <TodoRow
                                        key={todo.public_id}
                                        todo={todo}
                                        isBusy={busyId === todo.public_id}
                                        onToggle={toggle}
                                        actions={{
                                            onEdit: (item) => {
                                                setEditingTodo(item);
                                                setFormOpen(true);
                                            },
                                        }}
                                    />
                                ))}
                            </ul>
                        )}
                    </div>

                    {todos.length > 0 ? (
                        <div className="border-t border-border pt-4">
                            <Button
                                className="w-full"
                                onClick={handleOpenCreate}
                            >
                                <Plus className="size-4" />
                                Add todo
                            </Button>
                        </div>
                    ) : null}
                </SheetContent>
            </Sheet>

            <TodoFormModal
                open={formOpen}
                todo={editingTodo}
                onOpenChange={(nextOpen) => {
                    setFormOpen(nextOpen);

                    if (!nextOpen) {
                        setEditingTodo(null);
                    }
                }}
                onSuccess={handleMutated}
            />
        </>
    );
}

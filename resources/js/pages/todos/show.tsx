import { Head, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { TodoFormModal } from '@/components/todos/todo-form-modal';
import type { TTodoData } from '@/components/todos/todo-form-modal';
import { Button } from '@/components/ui/button';
import { reloadNextTodo } from '@/lib/reload-next-todo';
import { index as forYouIndex } from '@/routes/for-you';

interface ITodoShowPageProps {
    todo: TTodoData;
}

export default function TodoShowPage({ todo }: ITodoShowPageProps) {
    const [formOpen, setFormOpen] = useState(true);

    setLayoutProps({
        breadcrumbs: [
            { title: 'For you', href: forYouIndex() },
            { title: todo.title, href: '#' },
        ],
    });

    const handleOpenChange = (open: boolean): void => {
        setFormOpen(open);

        if (!open) {
            router.visit(forYouIndex(), { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title={todo.title} />
            <div className="min-h-full bg-background p-4 md:p-6">
                <h1 className="text-2xl font-semibold text-foreground">
                    {todo.title}
                </h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    Edit this todo, or go back to For you.
                </p>
                <Button
                    className="mt-4"
                    size="sm"
                    onClick={() => setFormOpen(true)}
                >
                    Edit todo
                </Button>
            </div>

            <TodoFormModal
                open={formOpen}
                todo={todo}
                onOpenChange={handleOpenChange}
                onSuccess={() => {
                    reloadNextTodo();
                    router.visit(forYouIndex(), { preserveScroll: true });
                }}
            />
        </>
    );
}

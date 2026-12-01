import { useEffect, useState } from 'react';
import { pickTodoEmptyPhrase, TODO_EMPTY_PHRASES } from '@/lib/todo-helpers';
import type { TTodoEmptyPhrase } from '@/lib/todo-helpers';

export function useEmptyTodoPhrase(
    nextTodo: App.Actions.Todo.Data.NextTodoData | null | undefined,
): TTodoEmptyPhrase {
    // The server and browser must render the same text, so pick at random only after mounting.
    const [phrase, setPhrase] = useState<TTodoEmptyPhrase>(
        TODO_EMPTY_PHRASES[0],
    );
    const [previousNextTodo, setPreviousNextTodo] = useState(nextTodo);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            setPhrase(pickTodoEmptyPhrase());
        }, 0);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, []);

    if (nextTodo !== previousNextTodo) {
        setPreviousNextTodo(nextTodo);

        if (nextTodo == null && previousNextTodo != null) {
            setPhrase(pickTodoEmptyPhrase());
        }
    }

    return phrase;
}

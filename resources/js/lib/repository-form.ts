/**
 * Turns a textarea of commands, one per line, into the list the server
 * expects. Blank lines are dropped.
 */
export function commandLines(value: unknown): string[] {
    if (typeof value !== 'string') {
        return [];
    }

    return value
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '');
}

/**
 * The error for a list field, or for the first of its items (for example
 * `setup_commands.2`).
 */
export function listFieldError(
    errors: Record<string, string | undefined>,
    field: string,
): string | undefined {
    if (errors[field]) {
        return errors[field];
    }

    const itemKey = Object.keys(errors).find((key) =>
        key.startsWith(`${field}.`),
    );

    return itemKey ? errors[itemKey] : undefined;
}

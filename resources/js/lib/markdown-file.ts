/** Whether a drag carries files, rather than text or a link. */
export function dragHasFiles(dataTransfer: DataTransfer | null): boolean {
    return [...(dataTransfer?.types ?? [])].includes('Files');
}

/** Whether a file is Markdown, by its name or its type. */
export function isMarkdownFile(file: File): boolean {
    const name = file.name.toLowerCase();

    return (
        name.endsWith('.md') ||
        name.endsWith('.markdown') ||
        file.type === 'text/markdown'
    );
}

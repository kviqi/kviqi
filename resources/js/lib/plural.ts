/**
 * A count with its word: "1 day", "3 days", or with an irregular plural,
 * "1 person", "3 people".
 */
export function plural(
    count: number,
    word: string,
    pluralWord = `${word}s`,
): string {
    return `${count} ${count === 1 ? word : pluralWord}`;
}

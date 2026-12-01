/** "45 min", "3 h" or "1 h 30 min", rounded to whole minutes. */
export function formatMinutes(minutes: number): string {
    const wholeMinutes = Math.round(minutes);
    const hours = Math.floor(wholeMinutes / 60);
    const rest = wholeMinutes % 60;

    if (hours === 0) {
        return `${rest} min`;
    }

    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

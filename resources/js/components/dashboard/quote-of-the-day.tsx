import { quoteForToday } from '@/components/dashboard/dashboard-quotes';

/** The quote of the day, as a quiet line under the cards. */
export function QuoteOfTheDay() {
    const quote = quoteForToday();

    return (
        <figure className="px-1 pt-1">
            <blockquote
                suppressHydrationWarning
                className="text-sm leading-relaxed text-foreground/80"
            >
                “{quote.text}”
            </blockquote>
            <figcaption
                suppressHydrationWarning
                className="mt-1 text-[12.5px] text-muted-foreground"
            >
                {quote.author} · quote of the day
            </figcaption>
        </figure>
    );
}

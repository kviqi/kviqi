import { Eyebrow } from '@/components/welcome/welcome-section';

export interface ISectionHeadingProps {
    eyebrow: string;
    title: string;
    description: string;
}

/** A small blue label, a big title and a line of lead text. */
export function SectionHeading({
    eyebrow,
    title,
    description,
}: ISectionHeadingProps) {
    return (
        <div className="max-w-2xl">
            <Eyebrow>{eyebrow}</Eyebrow>
            <h2 className="mt-2.5 text-3xl font-extrabold tracking-tight text-balance sm:text-4xl">
                {title}
            </h2>
            <p className="mt-4 text-lg leading-relaxed text-pretty text-muted-foreground">
                {description}
            </p>
        </div>
    );
}

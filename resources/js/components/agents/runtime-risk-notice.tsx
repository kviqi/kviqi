import { Info } from 'lucide-react';

const RISK_TEXT =
    "Agents on your own machine run at your own risk, with your own tools and login, so following those tools' terms is up to you.";

export interface IRuntimeRiskNoticeProps {
    /** `text` is a muted line; `box` a soft gray info box beside other cards. */
    variant?: 'text' | 'box';
}

/** Says that agents on your own machine run at your own risk. */
export function RuntimeRiskNotice({
    variant = 'text',
}: IRuntimeRiskNoticeProps) {
    if (variant === 'text') {
        return <p className="text-xs text-muted-foreground">{RISK_TEXT}</p>;
    }

    return (
        <aside
            aria-label="Your own risk"
            className="flex gap-2.5 rounded-[10px] bg-muted/60 px-3.5 py-3 text-[12.5px] leading-normal text-muted-foreground"
        >
            <Info
                className="mt-px size-4 shrink-0"
                strokeWidth={1.8}
                aria-hidden
            />
            <p>{RISK_TEXT}</p>
        </aside>
    );
}

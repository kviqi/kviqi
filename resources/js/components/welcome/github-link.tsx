import { Github } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { GITHUB_URL } from '@/components/welcome/constants';
import { cn } from '@/lib/utils';

export interface IGithubLinkProps {
    label: string;
    size?: 'sm' | 'lg';
    /** Show only the icon on narrow screens; the label stays for screen readers. */
    isLabelHiddenOnMobile?: boolean;
}

/** An outlined button to kviqi's code on GitHub. */
export function GithubLink({
    label,
    size = 'sm',
    isLabelHiddenOnMobile = false,
}: IGithubLinkProps) {
    return (
        <Button
            asChild
            variant="outline"
            size={size}
            className={cn(size === 'lg' && 'h-12 px-5')}
        >
            <a href={GITHUB_URL}>
                <Github aria-hidden />
                <span
                    className={cn(
                        isLabelHiddenOnMobile && 'sr-only sm:not-sr-only',
                    )}
                >
                    {label}
                </span>
            </a>
        </Button>
    );
}

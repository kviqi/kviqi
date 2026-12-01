import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, register } from '@/routes';

export interface IWelcomeCtaProps {
    isAuthenticated: boolean;
    /** What a visitor without an account sees, such as "Get started". */
    label: string;
}

/** The big blue button: sign up, or go to your dashboard when signed in. */
export function WelcomeCta({ isAuthenticated, label }: IWelcomeCtaProps) {
    return (
        <Button asChild size="lg" className="h-12 px-5">
            <Link href={isAuthenticated ? dashboard() : register()}>
                {isAuthenticated ? 'Go to your dashboard' : label}
                <ArrowRight aria-hidden />
            </Link>
        </Button>
    );
}

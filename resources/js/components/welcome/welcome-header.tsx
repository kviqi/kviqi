import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { NAV_SECTIONS } from '@/components/welcome/constants';
import { GithubLink } from '@/components/welcome/github-link';
import { dashboard, login, register } from '@/routes';

export interface IWelcomeHeaderProps {
    isAuthenticated: boolean;
}

export function WelcomeHeader({ isAuthenticated }: IWelcomeHeaderProps) {
    const appName = usePage().props.name;

    return (
        <header className="sticky top-0 z-50 border-b border-border bg-background/85 backdrop-blur-md">
            <div className="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 sm:px-8">
                <a
                    href="#top"
                    aria-label={appName}
                    className="flex shrink-0 items-center gap-2.5"
                >
                    <AppLogoIcon className="size-8 rounded-lg" />
                    <span className="hidden text-[19px] font-extrabold tracking-tight sm:inline">
                        {appName}
                    </span>
                </a>

                <nav
                    aria-label="Primary"
                    className="hidden flex-1 items-center gap-1 overflow-x-auto px-2 md:flex"
                >
                    {NAV_SECTIONS.map((section) => (
                        <a
                            key={section.href}
                            href={section.href}
                            className="shrink-0 rounded-md px-2.5 py-1.5 text-sm text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            {section.label}
                        </a>
                    ))}
                </nav>

                <div className="ml-auto flex shrink-0 items-center gap-2">
                    <GithubLink label="GitHub" isLabelHiddenOnMobile />
                    {isAuthenticated ? (
                        <Button asChild size="sm">
                            <Link href={dashboard()}>Dashboard</Link>
                        </Button>
                    ) : (
                        <>
                            <Button asChild variant="ghost" size="sm">
                                <Link href={login()}>Log in</Link>
                            </Button>
                            <Button asChild size="sm">
                                <Link href={register()}>Get started</Link>
                            </Button>
                        </>
                    )}
                </div>
            </div>
        </header>
    );
}

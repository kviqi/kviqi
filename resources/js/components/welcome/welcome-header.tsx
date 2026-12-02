import { Link, usePage } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { NAV_SECTIONS } from '@/components/welcome/constants';
import { GithubLink } from '@/components/welcome/github-link';
import { changelog, dashboard, home, login, register } from '@/routes';

export interface IWelcomeHeaderProps {
    isAuthenticated: boolean;
    /** Which public page it heads. On the changelog, the section links go back to the front page. */
    page?: 'home' | 'changelog';
}

export function WelcomeHeader({
    isAuthenticated,
    page = 'home',
}: IWelcomeHeaderProps) {
    const appName = usePage().props.name;
    const onFrontPage = page === 'home';
    const sectionHref = (hash: string): string =>
        onFrontPage ? hash : `${home().url}${hash}`;

    return (
        <header className="sticky top-0 z-50 border-b border-border bg-background/85 backdrop-blur-md">
            <div className="mx-auto flex h-16 max-w-6xl items-center gap-4 px-4 sm:px-8">
                <a
                    href={sectionHref('#top')}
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
                            href={sectionHref(section.href)}
                            className="shrink-0 rounded-md px-2.5 py-1.5 text-sm text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            {section.label}
                        </a>
                    ))}
                </nav>

                <div className="ml-auto flex shrink-0 items-center gap-2">
                    <Button
                        asChild
                        variant={onFrontPage ? 'ghost' : 'secondary'}
                        size="sm"
                    >
                        <Link
                            href={changelog()}
                            aria-current={onFrontPage ? undefined : 'page'}
                        >
                            <Sparkles aria-hidden />
                            <span className="sr-only sm:not-sr-only">
                                Changelog
                            </span>
                        </Link>
                    </Button>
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

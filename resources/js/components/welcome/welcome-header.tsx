import { Link, usePage } from '@inertiajs/react';
import { BookOpen, Github, Menu, Sparkles } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { GITHUB_URL, NAV_SECTIONS } from '@/components/welcome/constants';
import { GithubLink } from '@/components/welcome/github-link';
import { changelog, dashboard, home, login, register } from '@/routes';
import { index as docsIndex } from '@/routes/docs';

export interface IWelcomeHeaderProps {
    isAuthenticated: boolean;
    /** Which public page it heads. Off the front page, section links go back to the front page. */
    page?: 'home' | 'changelog' | 'docs';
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
                    <div className="hidden items-center gap-2 sm:flex">
                        <Button
                            asChild
                            variant={page === 'docs' ? 'secondary' : 'ghost'}
                            size="sm"
                        >
                            <Link
                                href={docsIndex()}
                                aria-current={
                                    page === 'docs' ? 'page' : undefined
                                }
                            >
                                <BookOpen aria-hidden />
                                Docs
                            </Link>
                        </Button>
                        <Button
                            asChild
                            variant={
                                page === 'changelog' ? 'secondary' : 'ghost'
                            }
                            size="sm"
                        >
                            <Link
                                href={changelog()}
                                aria-current={
                                    page === 'changelog' ? 'page' : undefined
                                }
                            >
                                <Sparkles aria-hidden />
                                Changelog
                            </Link>
                        </Button>
                        <GithubLink label="GitHub" />
                    </div>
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
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="sm"
                                className="px-2 sm:hidden"
                                aria-label="Menu"
                            >
                                <Menu aria-hidden />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-44">
                            <DropdownMenuItem asChild>
                                <Link
                                    href={docsIndex()}
                                    aria-current={
                                        page === 'docs' ? 'page' : undefined
                                    }
                                >
                                    <BookOpen aria-hidden />
                                    Docs
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <Link
                                    href={changelog()}
                                    aria-current={
                                        page === 'changelog'
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    <Sparkles aria-hidden />
                                    Changelog
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <a href={GITHUB_URL}>
                                    <Github aria-hidden />
                                    GitHub
                                </a>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
        </header>
    );
}

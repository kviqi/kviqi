import { Link, usePage } from '@inertiajs/react';
import {
    API_DOCS_URL,
    GITHUB_URL,
    LICENSE_NAME,
} from '@/components/welcome/constants';
import { changelog, login } from '@/routes';
import { index as docsIndex } from '@/routes/docs';

export function WelcomeFooter() {
    const appName = usePage().props.name;

    return (
        <footer className="border-t border-border">
            <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:px-8">
                <p>
                    &copy; {new Date().getFullYear()} {appName} · {LICENSE_NAME}
                </p>
                <div className="flex items-center gap-5">
                    <a
                        href={GITHUB_URL}
                        className="transition-colors hover:text-foreground"
                    >
                        GitHub
                    </a>
                    <Link
                        href={docsIndex()}
                        className="transition-colors hover:text-foreground"
                    >
                        Docs
                    </Link>
                    <Link
                        href={changelog()}
                        className="transition-colors hover:text-foreground"
                    >
                        Changelog
                    </Link>
                    <a
                        href={API_DOCS_URL}
                        className="transition-colors hover:text-foreground"
                    >
                        API docs
                    </a>
                    <Link
                        href={login()}
                        className="transition-colors hover:text-foreground"
                    >
                        Log in
                    </Link>
                </div>
            </div>
        </footer>
    );
}

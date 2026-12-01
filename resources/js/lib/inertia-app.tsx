import type { ReactElement } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';

const appName = import.meta.env.VITE_APP_NAME || 'kviqi';

/**
 * The browser entry (`app.tsx`) and the server entry (`ssr.tsx`) both use these, so a
 * server-rendered page hydrates into the same markup.
 */
export function pageTitle(title: string): string {
    return title ? `${title} - ${appName}` : appName;
}

export function withApp(app: ReactElement): ReactElement {
    return (
        <TooltipProvider delayDuration={0}>
            {app}
            <Toaster />
        </TooltipProvider>
    );
}

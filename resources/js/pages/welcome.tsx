import { usePage } from '@inertiajs/react';
import { AgentsSection } from '@/components/welcome/agents-section';
import { ChatSection } from '@/components/welcome/chat-section';
import { HeroSection } from '@/components/welcome/hero-section';
import { HowItWorksSection } from '@/components/welcome/how-it-works-section';
import { McpSection } from '@/components/welcome/mcp-section';
import { OpenSection } from '@/components/welcome/open-section';
import { ProjectsSection } from '@/components/welcome/projects-section';
import { PublicHead } from '@/components/welcome/public-head';
import type { IPublicPageSeo } from '@/components/welcome/public-head';
import { RuntimeSection } from '@/components/welcome/runtime-section';
import { WelcomeFooter } from '@/components/welcome/welcome-footer';
import { WelcomeHeader } from '@/components/welcome/welcome-header';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
    seo: IPublicPageSeo;
};

export default function Welcome() {
    const { auth, seo } = usePage<PageProps>().props;
    const isAuthenticated = Boolean(auth.user);

    return (
        <>
            <PublicHead seo={seo} />
            {/* The front page always wears kviqi's blue, whatever accent a visitor picked. */}
            <div
                data-accent="blue"
                className="min-h-screen bg-background text-foreground"
            >
                <WelcomeHeader isAuthenticated={isAuthenticated} />

                <main>
                    <HeroSection isAuthenticated={isAuthenticated} />
                    <HowItWorksSection />
                    <AgentsSection />
                    <ProjectsSection />
                    <ChatSection />
                    <RuntimeSection />
                    <McpSection />
                    <OpenSection />
                </main>

                <WelcomeFooter />
            </div>
        </>
    );
}

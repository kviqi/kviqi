import { Head } from '@inertiajs/react';

export interface IPublicPageSeo {
    title: string;
    headTitle: string;
    description: string;
    canonical: string;
    ogType: 'website' | 'article';
    siteName: string;
    image: string;
    imageAlt: string;
    structuredData: Record<string, unknown> | null;
}

export interface IPublicHeadProps {
    seo: IPublicPageSeo;
}

/**
 * Search and link-preview tags for public pages, kept in sync across SSR and
 * client-side Inertia navigation via matching `head-key` attributes.
 */
export function PublicHead({ seo }: IPublicHeadProps) {
    const structuredJson = seo.structuredData
        ? JSON.stringify(seo.structuredData).replace(/</g, '\\u003c')
        : null;

    return (
        <Head title={seo.headTitle}>
            {seo.description !== '' ? (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            ) : null}
            <link head-key="canonical" rel="canonical" href={seo.canonical} />

            <meta head-key="og:type" property="og:type" content={seo.ogType} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={seo.siteName}
            />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            {seo.description !== '' ? (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={seo.description}
                />
            ) : null}
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta head-key="og:image" property="og:image" content={seo.image} />
            <meta
                head-key="og:image:alt"
                property="og:image:alt"
                content={seo.imageAlt}
            />

            <meta
                head-key="twitter:card"
                name="twitter:card"
                content="summary"
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={seo.title}
            />
            {seo.description !== '' ? (
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={seo.description}
                />
            ) : null}
            <meta
                head-key="twitter:image"
                name="twitter:image"
                content={seo.image}
            />

            {structuredJson !== null ? (
                <script
                    head-key="structured-data"
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: structuredJson }}
                />
            ) : null}
        </Head>
    );
}

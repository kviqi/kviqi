import { Download } from 'lucide-react';
import { ProjectFileTextPreview } from '@/components/project-files/project-file-text-preview';
import { Button } from '@/components/ui/button';
import type { TProjectFileData } from '@/lib/project-files';
import { download as downloadFile } from '@/routes/files';

export interface IProjectFilePreviewProps {
    file: TProjectFileData;
}

/**
 * What a file looks like, as the server says it can be shown: text and
 * Markdown as read, an image or a PDF in the browser, and otherwise a way to
 * download it.
 */
export function ProjectFilePreview({ file }: IProjectFilePreviewProps) {
    const downloadHref = downloadFile.url(file.public_id);

    if (file.preview === 'image' && file.preview_url) {
        return (
            <img
                src={file.preview_url}
                alt={file.name}
                className="max-h-[60vh] max-w-full rounded-lg border border-border object-contain"
            />
        );
    }

    if (file.preview === 'pdf' && file.preview_url) {
        return (
            <object
                data={file.preview_url}
                type="application/pdf"
                aria-label={file.name}
                className="h-[60vh] w-full rounded-lg border border-border"
            >
                <DownloadInstead
                    href={downloadHref}
                    text="Your browser can’t show this PDF here."
                />
            </object>
        );
    }

    if (
        (file.preview === 'markdown' || file.preview === 'text') &&
        file.status === 'ready'
    ) {
        return (
            <ProjectFileTextPreview
                filePublicId={file.public_id}
                versionNumber={file.version_number}
                isMarkdown={file.preview === 'markdown'}
            />
        );
    }

    return (
        <DownloadInstead
            href={downloadHref}
            text={
                file.status === 'processing'
                    ? 'kviqi is still reading it.'
                    : 'There’s no preview for this kind of file.'
            }
        />
    );
}

interface IDownloadInsteadProps {
    href: string;
    text: string;
}

function DownloadInstead({ href, text }: IDownloadInsteadProps) {
    return (
        <div className="flex flex-wrap items-center gap-3 rounded-lg border border-dashed border-border p-4 text-sm text-muted-foreground">
            <span className="flex-1">{text}</span>
            <Button asChild variant="outline" size="sm" className="h-11 md:h-8">
                <a href={href} download>
                    <Download aria-hidden />
                    Download
                </a>
            </Button>
        </div>
    );
}

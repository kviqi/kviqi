import { ChevronDown } from 'lucide-react';
import { ProjectFileTextPreview } from '@/components/project-files/project-file-text-preview';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileReadTextProps {
    file: TProjectFileData;
}

/**
 * "Text kviqi read", folded away under a file's preview: the text it took
 * from a PDF, which is what agents read. It loads when opened.
 */
export function ProjectFileReadText({ file }: IProjectFileReadTextProps) {
    return (
        <Collapsible className="grid gap-2">
            <CollapsibleTrigger className="group inline-flex min-h-11 items-center gap-1.5 justify-self-start rounded-[7px] text-[13px] font-medium text-muted-foreground hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none md:min-h-8">
                <ChevronDown
                    className="size-3.5 transition-transform group-data-[state=open]:rotate-180"
                    aria-hidden
                />
                Text kviqi read
            </CollapsibleTrigger>
            <CollapsibleContent>
                <ProjectFileTextPreview
                    filePublicId={file.public_id}
                    versionNumber={file.version_number}
                    isMarkdown={file.reader === 'ai'}
                />
            </CollapsibleContent>
        </Collapsible>
    );
}

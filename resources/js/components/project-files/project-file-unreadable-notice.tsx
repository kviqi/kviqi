import { CircleAlert } from 'lucide-react';
import { ProjectFileReadAgainButton } from '@/components/project-files/project-file-read-again-button';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { PROJECT_FILE_STATUS_PILLS } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileUnreadableNoticeProps {
    file: TProjectFileData;
    onChanged(): void;
}

/**
 * Why kviqi couldn't read a file, in full, and "Read again". Nothing for a
 * file that is read or being read.
 */
export function ProjectFileUnreadableNotice({
    file,
    onChanged,
}: IProjectFileUnreadableNoticeProps) {
    const pill = PROJECT_FILE_STATUS_PILLS[file.status];

    if (file.status !== 'unreadable' && file.status !== 'failed') {
        return null;
    }

    return (
        <Alert>
            <CircleAlert aria-hidden />
            <AlertTitle>{pill?.label}</AlertTitle>
            <AlertDescription>
                {file.unreadable_reason ? (
                    <p>{file.unreadable_reason}</p>
                ) : null}
                <div className="mt-2">
                    <ProjectFileReadAgainButton
                        file={file}
                        onChanged={onChanged}
                    />
                </div>
            </AlertDescription>
        </Alert>
    );
}

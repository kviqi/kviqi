import { RefreshCw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useProjectFileActions } from '@/hooks/use-project-file-actions';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileReadAgainButtonProps {
    file: TProjectFileData;
    /** It is being read again, so the sheet loads again. */
    onChanged(): void;
    /** A quiet ghost button, for a file that was read fine. */
    quiet?: boolean;
}

/** "Read again": kviqi reads the file once more, such as after an AI was set up. */
export function ProjectFileReadAgainButton({
    file,
    onChanged,
    quiet = false,
}: IProjectFileReadAgainButtonProps) {
    const { isRereading, reread } = useProjectFileActions(file, onChanged);

    return (
        <Button
            type="button"
            variant={quiet ? 'ghost' : 'outline'}
            onClick={reread}
            disabled={isRereading}
            className="h-11 md:h-9"
        >
            {isRereading ? <Spinner /> : <RefreshCw aria-hidden />}
            Read again
        </Button>
    );
}

import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileImageViewerProps {
    file: TProjectFileData;
    open: boolean;
    onOpenChange(open: boolean): void;
}

/**
 * An image file as large as the window allows, over the page: what the
 * thumbnail in a file row opens, so a screenshot can be read on its own
 * without the sheet around it.
 */
export function ProjectFileImageViewer({
    file,
    open,
    onOpenChange,
}: IProjectFileImageViewerProps) {
    if (file.preview_url === null) {
        return null;
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="p-2.5 sm:max-w-5xl sm:p-3">
                <DialogTitle className="sr-only">{file.name}</DialogTitle>
                <DialogDescription className="sr-only">
                    The image in {file.name}
                </DialogDescription>
                <img
                    src={file.preview_url}
                    alt={file.name}
                    className="max-h-[78vh] w-full rounded-[10px] object-contain"
                />
            </DialogContent>
        </Dialog>
    );
}

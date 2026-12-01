import { PROJECT_FILE_ICONS, projectFileIconKind } from '@/lib/project-files';
import type { TProjectFileData } from '@/lib/project-files';

export interface IProjectFileTypeIconProps {
    file: Pick<TProjectFileData, 'name' | 'preview'>;
    className?: string;
}

/** A file's type as an icon: an image, a sheet, an archive, code, a document or any file. */
export function ProjectFileTypeIcon({
    file,
    className,
}: IProjectFileTypeIconProps) {
    const Icon = PROJECT_FILE_ICONS[projectFileIconKind(file)];

    return <Icon className={className} aria-hidden />;
}

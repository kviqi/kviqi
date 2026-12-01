import { Head, router, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import { ContainerPageHeader } from '@/components/containers/container-page-header';
import { ProjectTabs } from '@/components/containers/project-overview/project-tabs';
import type { TContainerData } from '@/components/containers/types';
import { PageCard } from '@/components/page-card';
import { FileDropZone } from '@/components/project-files/file-drop-zone';
import { FileUploadList } from '@/components/project-files/file-upload-list';
import { ProjectFileList } from '@/components/project-files/project-file-list';
import { ProjectFileSearchHits } from '@/components/project-files/project-file-search-hits';
import { ProjectFileSheet } from '@/components/project-files/project-file-sheet';
import { ProjectFilesToolbar } from '@/components/project-files/project-files-toolbar';
import { useFileUploads } from '@/hooks/use-file-uploads';
import {
    PROJECT_FILES_PROPS,
    useProjectFilesLive,
} from '@/hooks/use-project-files-live';
import { useProjectFilesSearch } from '@/hooks/use-project-files-search';
import type { TProjectFileData } from '@/lib/project-files';
import { show as showContainer } from '@/routes/containers';
import { store as storeFile } from '@/routes/containers/files';

interface IContainerFilesPageProps {
    container: TContainerData;
    files: TProjectFileData[];
    filters: App.Actions.ProjectFile.Data.ListProjectFilesData;
}

/** A project's files: what they are and say, searchable, with uploads and each file's sheet. */
export default function ContainerFilesPage({
    container,
    files,
    filters,
}: IContainerFilesPageProps) {
    const [openFileId, setOpenFileId] = useState<string | null>(null);
    const search = useProjectFilesSearch(container.public_id, filters);
    const uploads = useFileUploads(storeFile.url(container.public_id), () =>
        router.reload({ only: PROJECT_FILES_PROPS }),
    );
    useProjectFilesLive(container.public_id);

    const isFiltered = search.query.trim() !== '' || filters.attached_to_tasks;

    setLayoutProps({
        breadcrumbs: [
            { title: container.name, href: showContainer(container.public_id) },
        ],
    });

    return (
        <>
            <Head title={`${container.name} Files`} />
            <div className="min-h-full bg-background px-4 pt-4 pb-6 md:px-6 md:pt-[18px]">
                <ContainerPageHeader container={container} />
                <ProjectTabs container={container} />
                <div className="mt-5 flex max-w-4xl flex-col gap-4">
                    <FileDropZone
                        maxSizeMb={uploads.maxSizeMb}
                        onFiles={(picked) => void uploads.upload(picked)}
                    >
                        <FileUploadList
                            uploads={uploads.uploads}
                            onDismiss={uploads.dismiss}
                        />
                    </FileDropZone>
                    <ProjectFilesToolbar
                        query={search.query}
                        onQueryChange={search.setQuery}
                        attachedOnly={search.attachedOnly}
                        onAttachedOnlyChange={search.setAttachedOnly}
                    />
                    {search.hasContentQuery ? (
                        <ProjectFileSearchHits
                            hits={search.hits}
                            isSearching={search.isSearching}
                            onOpen={setOpenFileId}
                        />
                    ) : null}
                    <PageCard
                        title="Files"
                        note={isFiltered ? 'That match' : 'Newest first'}
                        className="px-2 pt-4 pb-2"
                        headerClassName="px-2.5 pb-1.5"
                    >
                        {files.length === 0 ? (
                            <p className="px-2.5 py-3 text-sm text-muted-foreground">
                                {isFiltered
                                    ? 'No files match.'
                                    : 'No files yet. Add contracts, specs or notes here; kviqi reads them so you and your agents can ask about them.'}
                            </p>
                        ) : (
                            <ProjectFileList
                                files={files}
                                onOpen={(file) => setOpenFileId(file.public_id)}
                                aria-label={`${container.name} files`}
                            />
                        )}
                    </PageCard>
                </div>
            </div>
            <ProjectFileSheet
                filePublicId={openFileId}
                onClose={() => setOpenFileId(null)}
            />
        </>
    );
}

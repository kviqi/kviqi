//! Folders and files only you can read: the config and the run folders.

use std::fs;
use std::io;
use std::path::Path;

/// Creates a folder readable only by you (0700), or makes an existing one so.
/// `recursive` also creates missing parent folders, and accepts an existing folder.
pub fn create_private_dir(path: &Path, recursive: bool) -> io::Result<()> {
    let mut builder = fs::DirBuilder::new();
    builder.recursive(recursive);
    #[cfg(unix)]
    std::os::unix::fs::DirBuilderExt::mode(&mut builder, 0o700);
    builder.create(path)?;

    // The mode above is reduced by the umask and skipped for an existing folder.
    restrict(path, 0o700)
}

/// Opens a file for writing, without emptying it, readable only by you (0600).
/// An existing file keeps its old mode when opened, so it is set again here,
/// before anything is written.
pub fn open_private_file(path: &Path) -> io::Result<fs::File> {
    let mut options = fs::OpenOptions::new();
    options.write(true).create(true).truncate(false);
    #[cfg(unix)]
    std::os::unix::fs::OpenOptionsExt::mode(&mut options, 0o600);
    let file = options.open(path)?;

    restrict(path, 0o600)?;
    Ok(file)
}

/// Replaces a file's contents, readable only by you (0600) before anything is
/// written, and waits until they are on disk.
pub fn write_private_file(path: &Path, contents: &[u8]) -> io::Result<()> {
    use std::io::Write as _;

    let mut file = open_private_file(path)?;
    file.set_len(0)?;
    file.write_all(contents)?;
    file.sync_all()
}

fn restrict(path: &Path, mode: u32) -> io::Result<()> {
    #[cfg(unix)]
    {
        use std::os::unix::fs::PermissionsExt;

        fs::set_permissions(path, fs::Permissions::from_mode(mode))
    }
    #[cfg(not(unix))]
    {
        let _ = (path, mode);
        Ok(())
    }
}

/// Who owns a file or folder: the user id on Unix, and the same for everyone elsewhere.
pub fn owner_of(metadata: &fs::Metadata) -> u32 {
    #[cfg(unix)]
    {
        std::os::unix::fs::MetadataExt::uid(metadata)
    }
    #[cfg(not(unix))]
    {
        let _ = metadata;
        0
    }
}

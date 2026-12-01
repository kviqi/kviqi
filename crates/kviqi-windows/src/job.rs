//! A Windows job object: a group of processes that can be killed together.
//! A program put in one takes everything it starts along with it, as a
//! process group does on Unix.

#![allow(unsafe_code)]

use std::io;
use std::mem::size_of;
use std::os::windows::io::AsRawHandle;
use std::os::windows::process::CommandExt as _;
use std::process::{Child, Command};
use std::ptr;

use windows_sys::Win32::Foundation::{CloseHandle, HANDLE, INVALID_HANDLE_VALUE};
use windows_sys::Win32::System::Diagnostics::ToolHelp::{
    CreateToolhelp32Snapshot, TH32CS_SNAPTHREAD, THREADENTRY32, Thread32First, Thread32Next,
};
use windows_sys::Win32::System::JobObjects::{
    AssignProcessToJobObject, CreateJobObjectW, JOB_OBJECT_LIMIT_KILL_ON_JOB_CLOSE,
    JOBOBJECT_EXTENDED_LIMIT_INFORMATION, JobObjectExtendedLimitInformation,
    SetInformationJobObject, TerminateJobObject,
};
use windows_sys::Win32::System::Threading::{
    CREATE_SUSPENDED, OpenThread, ResumeThread, THREAD_SUSPEND_RESUME,
};

/// A job holding one program and everything it starts. Dropping it kills
/// them all, so nothing outlives the job by accident.
#[derive(Debug)]
pub struct JobObject {
    handle: HANDLE,
}

impl JobObject {
    /// Starts `command` in a new job. It starts suspended, joins the job, and
    /// only then runs, so nothing it starts can slip out of the job first.
    /// Any creation flags set on `command` are replaced.
    pub fn spawn(command: &mut Command) -> io::Result<(Child, Self)> {
        let mut child = command.creation_flags(CREATE_SUSPENDED).spawn()?;
        let joined = Self::for_child(&child).and_then(|job| {
            resume_threads(child.id())?;
            Ok(job)
        });

        match joined {
            Ok(job) => Ok((child, job)),
            Err(error) => {
                let _ = child.kill();
                let _ = child.wait();
                Err(error)
            }
        }
    }

    /// Puts a just-started program in a new job. Anything it starts from now
    /// on joins the job too.
    fn for_child(child: &Child) -> io::Result<Self> {
        // SAFETY: both pointers may be null: no security attributes, no name.
        let handle = unsafe { CreateJobObjectW(ptr::null(), ptr::null()) };
        if handle.is_null() {
            return Err(io::Error::last_os_error());
        }
        let job = Self { handle };

        let mut limits = JOBOBJECT_EXTENDED_LIMIT_INFORMATION::default();
        limits.BasicLimitInformation.LimitFlags = JOB_OBJECT_LIMIT_KILL_ON_JOB_CLOSE;
        // SAFETY: `job.handle` is a job we own, and `limits` is a live value of
        // the type this information class takes, with its size passed alongside.
        let limited = unsafe {
            SetInformationJobObject(
                job.handle,
                JobObjectExtendedLimitInformation,
                (&raw const limits).cast(),
                u32::try_from(size_of::<JOBOBJECT_EXTENDED_LIMIT_INFORMATION>())
                    .unwrap_or(u32::MAX),
            )
        };
        if limited == 0 {
            return Err(io::Error::last_os_error());
        }

        // SAFETY: `job.handle` is a job we own, and the child's handle stays
        // open for as long as `child` is borrowed.
        let assigned = unsafe { AssignProcessToJobObject(job.handle, child.as_raw_handle()) };
        if assigned == 0 {
            return Err(io::Error::last_os_error());
        }

        Ok(job)
    }

    /// Kills every process in the job.
    pub fn kill(&self) {
        // SAFETY: `self.handle` is a job we own until drop.
        unsafe {
            TerminateJobObject(self.handle, 1);
        }
    }
}

/// Resumes every thread of a process that was started suspended, which is
/// its first thread.
fn resume_threads(process_id: u32) -> io::Result<()> {
    // SAFETY: a thread snapshot takes no pointers. The process id is ignored for threads.
    let snapshot = unsafe { CreateToolhelp32Snapshot(TH32CS_SNAPTHREAD, 0) };
    if snapshot == INVALID_HANDLE_VALUE {
        return Err(io::Error::last_os_error());
    }
    let snapshot = OwnedHandle(snapshot);

    let mut entry = THREADENTRY32 {
        dwSize: u32::try_from(size_of::<THREADENTRY32>()).unwrap_or(u32::MAX),
        ..THREADENTRY32::default()
    };
    let mut resumed = 0;
    // SAFETY: `snapshot.0` is a live snapshot, and `entry` is a live value with
    // its size set, as these calls need.
    let mut more = unsafe { Thread32First(snapshot.0, &raw mut entry) } != 0;
    while more {
        if entry.th32OwnerProcessID == process_id {
            // SAFETY: opening a thread by id takes no pointers; a null result is checked.
            let thread = unsafe { OpenThread(THREAD_SUSPEND_RESUME, 0, entry.th32ThreadID) };
            if !thread.is_null() {
                let thread = OwnedHandle(thread);
                // SAFETY: `thread.0` was just opened with the right to resume it.
                if unsafe { ResumeThread(thread.0) } != u32::MAX {
                    resumed += 1;
                }
            }
        }
        // SAFETY: as for `Thread32First` above.
        more = unsafe { Thread32Next(snapshot.0, &raw mut entry) } != 0;
    }

    if resumed == 0 {
        return Err(io::Error::other(
            "Could not start the program's first thread.",
        ));
    }
    Ok(())
}

/// A handle closed when dropped.
struct OwnedHandle(HANDLE);

impl Drop for OwnedHandle {
    fn drop(&mut self) {
        // SAFETY: the handle was opened by this module and is closed once.
        unsafe {
            CloseHandle(self.0);
        }
    }
}

impl Drop for JobObject {
    fn drop(&mut self) {
        // SAFETY: we own the handle and close it once. The job's kill-on-close
        // limit then kills anything still in it.
        unsafe {
            CloseHandle(self.handle);
        }
    }
}

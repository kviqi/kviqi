//! This program's own input and output, kept from the programs it starts.

#![allow(unsafe_code)]

use windows_sys::Win32::Foundation::{
    HANDLE_FLAG_INHERIT, INVALID_HANDLE_VALUE, SetHandleInformation,
};
use windows_sys::Win32::System::Console::{
    GetStdHandle, STD_ERROR_HANDLE, STD_INPUT_HANDLE, STD_OUTPUT_HANDLE,
};

/// Stops programs started from now on inheriting this program's input and
/// output. Windows otherwise hands them every inheritable handle, so a program
/// left running in the background would hold open a pipe that whoever started
/// this one, such as PowerShell, waits on to close. The programs still get
/// the input and output they are given when started.
pub fn stop_inheriting_std_handles() {
    for which in [STD_INPUT_HANDLE, STD_OUTPUT_HANDLE, STD_ERROR_HANDLE] {
        // SAFETY: `GetStdHandle` only reads this process's standard handles.
        let handle = unsafe { GetStdHandle(which) };
        if handle.is_null() || handle == INVALID_HANDLE_VALUE {
            continue;
        }
        // SAFETY: `handle` is one of this process's own open standard handles,
        // and only its inherit flag is changed.
        unsafe {
            SetHandleInformation(handle, HANDLE_FLAG_INHERIT, 0);
        }
    }
}

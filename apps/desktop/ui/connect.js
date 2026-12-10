// The connect page: asks for the server's address, and lets the app check it
// and open it. With a saved server it connects straight away, unless it was
// opened from "Change server…".

const { invoke } = window.__TAURI__.core;

const form = document.getElementById('connect-form');
const input = document.getElementById('server-url');
const button = form.querySelector('button[type="submit"]');
const error = document.getElementById('error');
const connecting = document.getElementById('connecting');
const updateApp = document.getElementById('update-app');

// `problem` is a message, or what `connect` refused with: { message, update_app }.
function showForm(problem) {
    const message = problem?.message ?? problem;

    connecting.hidden = true;
    form.hidden = false;
    button.disabled = false;
    error.hidden = !message;
    error.textContent = message ? String(message) : '';
    // When this app is too old for the server, updating it is the fix.
    updateApp.hidden = !problem?.update_app;
    input.focus();
}

updateApp.addEventListener('click', async () => {
    updateApp.disabled = true;
    updateApp.textContent = 'Updating…';

    try {
        // On success the app restarts into the new version.
        await invoke('update_app');
    } catch (message) {
        error.textContent = String(message);
        error.hidden = false;
    } finally {
        updateApp.disabled = false;
        updateApp.textContent = 'Update the app';
    }
});

async function connect(url) {
    button.disabled = true;
    error.hidden = true;
    updateApp.hidden = true;

    try {
        // On success the app loads the server's web app in this window.
        await invoke('connect', { url });
    } catch (problem) {
        showForm(problem);
    }
}

form.addEventListener('submit', (event) => {
    event.preventDefault();
    connect(input.value);
});

async function start() {
    let saved = null;

    try {
        ({ server_url: saved } = await invoke('saved_server'));
    } catch (message) {
        showForm(String(message));

        return;
    }

    const changing = new URLSearchParams(location.search).has('change');

    if (saved) {
        input.value = saved;
    }

    if (saved && !changing) {
        document.getElementById('connecting-url').textContent = saved;
        connecting.hidden = false;
        await connect(saved);
    } else {
        showForm();
    }
}

start();

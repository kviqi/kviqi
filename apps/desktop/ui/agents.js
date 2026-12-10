// "Agents on this computer": turn the built-in runtime on or off, and see
// what it's doing. Opened by itself once after connecting (?first), and with
// Ctrl+Shift+A.

const { invoke } = window.__TAURI__.core;

const TOOL_NAMES = {
    claude: 'Claude Code',
    codex: 'Codex',
    gemini: 'Gemini CLI',
    cursor: 'Cursor',
    qwen: 'Qwen Code',
    antigravity: 'Antigravity',
};

const SERVICE_TEXT =
    'The kviqi service already runs agents on this computer. Keep using it, or stop it with “kviqi stop” and turn this on instead.';

const state = document.getElementById('state');
const details = document.getElementById('details');
const message = document.getElementById('message');
const error = document.getElementById('error');
const primary = document.getElementById('primary');
const secondary = document.getElementById('secondary');
const kept = document.getElementById('kept');

const isFirst = new URLSearchParams(location.search).has('first');
let overview = null;
let lastPhase = null;
let primaryAction = null;
let secondaryAction = null;
let isBusy = false;

primary.addEventListener('click', () => primaryAction && run(primaryAction));
secondary.addEventListener(
    'click',
    () => secondaryAction && run(secondaryAction),
);

const openKviqi = () => invoke('open_kviqi');

function paragraph(text, className) {
    const element = document.createElement('p');
    element.textContent = text;

    if (className) {
        element.className = className;
    }

    return element;
}

function showPrimary(label, action) {
    primary.hidden = false;
    primary.textContent = label;
    primary.disabled = isBusy;
    primaryAction = action;
}

function toolList(tools) {
    if (tools.length === 0) {
        return 'No AI tools found. Install Claude Code, Codex, Gemini CLI, Cursor or Qwen Code, then turn this off and on again.';
    }

    const names = tools.map((tool) =>
        [TOOL_NAMES[tool.id] ?? tool.id, tool.version]
            .filter(Boolean)
            .join(' '),
    );

    return `Found: ${names.join(', ')}.`;
}

async function turnOn() {
    await invoke('agents_turn_on');
    await refreshOverview();
}

async function turnOff() {
    await invoke('agents_turn_off');
    await refreshOverview();
}

function render(status) {
    // Pairing or turning off changes what the overview says.
    if (lastPhase !== null && lastPhase !== status.phase) {
        refreshOverview().catch(() => {});
    }

    lastPhase = status.phase;
    details.replaceChildren();
    secondary.textContent = isFirst ? 'Not now' : 'Back to kviqi';
    secondaryAction = openKviqi;
    primary.hidden = true;
    primaryAction = null;
    message.hidden = !status.message;
    message.textContent = status.message ?? '';

    switch (status.phase) {
        case 'pairing':
            state.textContent = 'Approve this computer in kviqi';
            details.append(
                paragraph(
                    'On kviqi’s Runtimes page, press Approve next to this code. Nothing needs installing.',
                ),
                paragraph(status.user_code, 'code'),
            );
            showPrimary('Open the approval page', async () => {
                const url = new URL(status.verification_url);

                if (url.protocol === 'https:' || url.protocol === 'http:') {
                    location.href = url.href;
                }
            });
            secondary.textContent = 'Cancel';
            secondaryAction = turnOff;
            break;
        case 'starting':
            state.textContent = 'Connecting…';
            showPrimary('Turn off', turnOff);
            break;
        case 'running':
            state.textContent =
                status.running > 0
                    ? `On · running ${status.running} ${status.running === 1 ? 'agent' : 'agents'}`
                    : 'On · waiting for work';
            details.append(paragraph(toolList(status.tools), 'small'));
            showPrimary('Turn off', turnOff);
            break;
        case 'retrying':
            state.textContent = 'Can’t run agents right now';
            details.append(
                paragraph('It tries again by itself in a moment.', 'small'),
            );
            showPrimary('Turn off', turnOff);
            break;
        default:
            if (overview?.service_installed) {
                state.textContent = 'Agents already run here';
                details.append(paragraph(SERVICE_TEXT, 'small'));
                showPrimary('Check again', refreshOverview);
            } else {
                state.textContent = 'Off';
                showPrimary(
                    overview?.paired
                        ? 'Turn on'
                        : 'Pair this computer and turn on',
                    turnOn,
                );
            }
    }
}

function renderKept() {
    if (overview?.error) {
        error.textContent = overview.error;
        error.hidden = false;
    }

    if (overview?.kept === 'keychain') {
        kept.textContent =
            'This computer’s key to kviqi is kept in your system keychain.';
    } else if (overview?.kept === 'file') {
        kept.textContent =
            'This computer has no keychain, so its key to kviqi is kept in a file only you can read: ~/.config/kviqi/desktop-runtime.json.';
    }

    kept.hidden = !overview?.kept;
}

async function run(action) {
    isBusy = true;
    primary.disabled = true;
    error.hidden = true;

    try {
        await action();
    } catch (problem) {
        error.textContent = String(problem);
        error.hidden = false;
    } finally {
        isBusy = false;
        primary.disabled = false;
    }
}

async function refreshOverview() {
    overview = await invoke('agents_overview');
    renderKept();
    lastPhase = null;
    await refreshStatus();
}

async function refreshStatus() {
    render(await invoke('agents_status'));
}

run(refreshOverview);
setInterval(() => {
    if (!isBusy) {
        refreshStatus().catch(() => {});
    }
}, 1500);

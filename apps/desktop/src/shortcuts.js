// Keyboard shortcuts a browser has but a bare window doesn't, and the app's
// own pages. Runs on every page in the window, and talks to the app only by
// going to the kviqi-desktop: addresses below, which the app catches.
(() => {
    const CHANGE_SERVER_URL = 'kviqi-desktop:change-server';
    const AGENTS_URL = 'kviqi-desktop:agents';

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.repeat) {
            return;
        }

        const key = event.key.toLowerCase();
        const control = event.ctrlKey || event.metaKey;
        const onlyAlt = event.altKey && !control && !event.shiftKey;

        if (onlyAlt && key === 'arrowleft') {
            history.back();
        } else if (onlyAlt && key === 'arrowright') {
            history.forward();
        } else if (
            key === 'f5' ||
            (control && !event.altKey && !event.shiftKey && key === 'r')
        ) {
            location.reload();
        } else if (control && event.shiftKey && !event.altKey && key === 's') {
            location.href = CHANGE_SERVER_URL;
        } else if (control && event.shiftKey && !event.altKey && key === 'a') {
            location.href = AGENTS_URL;
        } else {
            return;
        }

        event.preventDefault();
    });
})();

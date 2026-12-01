import { http } from '@inertiajs/react';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

type TEchoInstance = Echo<'reverb'>;

let echoInstance: TEchoInstance | null = null;
let socketHeaderRegistered = false;

function readXsrfToken(): string | null {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    if (!match?.[1]) {
        return null;
    }

    return decodeURIComponent(match[1]);
}

function registerSocketIdHeader(echo: TEchoInstance): void {
    if (socketHeaderRegistered) {
        return;
    }

    socketHeaderRegistered = true;

    http.onRequest((config) => {
        const socketId = echo.socketId();

        if (socketId) {
            config.headers = {
                ...config.headers,
                'X-Socket-Id': socketId,
            };
        }

        return config;
    });
}

/**
 * Shared Echo client for Reverb. Returns null when VITE_REVERB_APP_KEY is unset.
 */
export function getEcho(): TEchoInstance | null {
    const key = import.meta.env.VITE_REVERB_APP_KEY;

    if (!key) {
        return null;
    }

    if (echoInstance !== null) {
        return echoInstance;
    }

    window.Pusher = Pusher;

    echoInstance = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
        authorizer: (channel) => ({
            authorize: (socketId, callback) => {
                const xsrfToken = readXsrfToken();

                void window
                    .fetch('/broadcasting/auth', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
                        },
                        body: JSON.stringify({
                            socket_id: socketId,
                            channel_name: channel.name,
                        }),
                    })
                    .then(async (response) => {
                        if (!response.ok) {
                            throw new Error(
                                `Broadcast auth failed (${response.status})`,
                            );
                        }

                        return response.json();
                    })
                    .then((data) => {
                        callback(null, data);
                    })
                    .catch((error: Error) => {
                        callback(error, null);
                    });
            },
        }),
    });

    registerSocketIdHeader(echoInstance);

    return echoInstance;
}

/**
 * Whether the Reverb connection is up, so broadcast changes arrive.
 */
export function isRealtimeConnected(): boolean {
    return getEcho()?.connectionStatus() === 'connected';
}

/**
 * Calls the listener whenever the Reverb connection goes up or down.
 */
export function onRealtimeConnectionChange(listener: () => void): () => void {
    const echo = getEcho();

    if (echo === null) {
        return () => {};
    }

    return echo.connector.onConnectionChange(() => listener());
}

declare global {
    interface Window {
        Pusher: typeof Pusher;
    }
}

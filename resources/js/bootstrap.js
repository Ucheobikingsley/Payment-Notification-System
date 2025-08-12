// Import Echo and Pusher client for Reverb
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Make Pusher available globally (required by Laravel Echo)
window.Pusher = Pusher;

// Configure Echo when DOM is ready
async function configureEcho() {
    try {
        // Check if CSRF token is available
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // If no CSRF token in meta, try to fetch it from the API
        let finalCsrfToken = csrfToken;
        if (!finalCsrfToken) {
            try {
                const response = await fetch('/csrf-token', {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (response.ok) {
                    const data = await response.json();
                    finalCsrfToken = data.token;
                }
            } catch (error) {
                console.error('❌ Failed to fetch CSRF token:', error);
            }
        }

        if (!Echo) {
            throw new Error('Echo class not available');
        }

        // Configure Echo with Reverb using pusher broadcaster (Reverb is compatible with Pusher)
        const reverbPort = import.meta.env.VITE_REVERB_PORT || 8081;
        const reverbHost = import.meta.env.VITE_REVERB_HOST || '127.0.0.1';
        const reverbKey = import.meta.env.VITE_REVERB_APP_KEY || 'v63xy0qbwiwgkcnq2r4a';

        window.Echo = new Echo({
            broadcaster: 'pusher', // Use pusher broadcaster for Reverb compatibility
            key: reverbKey,
            wsHost: reverbHost,
            wsPort: reverbPort,
            wssPort: reverbPort,
            forceTLS: false,
            encrypted: false,
            enabledTransports: ['ws', 'wss'],
            disableStats: true,
            authEndpoint: '/broadcasting/auth',
            auth: {
                headers: {
                    'X-CSRF-TOKEN': finalCsrfToken || '',
                },
            },
        });

        console.log('✅ Echo configured successfully with Reverb');
    } catch (error) {
        console.error('❌ Failed to configure Echo:', error.message);
    }
}

// Wait for DOM to be ready before configuring Echo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
        configureEcho();
    });
} else {
    configureEcho();
}

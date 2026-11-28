import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import os from 'os';

function getLocalIp() {
    const interfaces = os.networkInterfaces();
    const addresses = [];

    for (const name of Object.keys(interfaces)) {
        for (const net of interfaces[name] || []) {
            if (net.family === 'IPv4' && !net.internal) {
                addresses.push(net.address);
            }
        }
    }

    return addresses.find((address) => (
        address.startsWith('10.')
        || address.startsWith('192.168.')
        || /^172\.(1[6-9]|2\d|3[01])\./.test(address)
    )) || addresses[0] || '127.0.0.1';
}

const localIp = getLocalIp();

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    alias: 'body',
                    weights: [300, 400, 500, 600, 700, 800],
                    styles: ['normal', 'italic'],
                    subsets: ['latin'],
                    fallbacks: ['Segoe UI', 'Arial', 'sans-serif'],
                    optimizedFallbacks: false,
                    preload: [{ weight: 400, style: 'normal' }],
                }),
                bunny('Cormorant Garamond', {
                    alias: 'display',
                    weights: [400, 500, 600, 700],
                    styles: ['normal', 'italic'],
                    subsets: ['latin'],
                    fallbacks: ['Georgia', 'serif'],
                    optimizedFallbacks: false,
                    preload: [{ weight: 600, style: 'normal' }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        cors: true,
        hmr: {
            host: localIp,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

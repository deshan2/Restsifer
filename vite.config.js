import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/admin.css', 'resources/js/admin.js', 'resources/css/public.css', 'resources/js/public.js', 'resources/css/tenant.css', 'resources/js/tenant.js', 'resources/js/tenant-profile.js', 'resources/js/tenant-saved-properties.js', 'resources/js/tenant-enquiries.js', 'resources/js/tenant-enquiry-details.js', 'resources/js/tenant-viewing-requests.js', 'resources/js/tenant-notifications.js', 'resources/css/landlord.css', 'resources/js/landlord.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});

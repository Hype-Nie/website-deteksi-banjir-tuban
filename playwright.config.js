import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser',
    fullyParallel: false,
    workers: 1,
    timeout: 60000,
    use: {
        baseURL: 'http://127.0.0.1:8012',
        headless: true,
        screenshot: 'only-on-failure',
    },
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8012',
        url: 'http://127.0.0.1:8012',
        reuseExistingServer: false,
        timeout: 30000,
    },
});

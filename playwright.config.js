import { defineConfig, devices } from '@playwright/test';

const baseURL = 'http://127.0.0.1:8123';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 120_000,
    expect: {
        timeout: 15_000,
    },
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report' }]],
    globalSetup: './tests/e2e/global-setup.js',
    use: {
        baseURL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        viewport: { width: 1280, height: 800 },
    },
    projects: [
        {
            name: 'chromium',
            use: { ...devices['Desktop Chrome'], viewport: { width: 1280, height: 800 } },
        },
    ],
    webServer: {
        command: 'php -S 127.0.0.1:8123 -t public tests/e2e/router.php',
        url: baseURL,
        reuseExistingServer: false,
        timeout: 30_000,
        env: {
            ...process.env,
            APP_ENV: 'local',
            APP_URL: baseURL,
            CACHE_STORE: 'file',
            SESSION_DRIVER: 'file',
            QUEUE_CONNECTION: 'sync',
            MAIL_MAILER: 'log',
        },
    },
});

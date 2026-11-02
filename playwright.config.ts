// Browser tests (UI migration plan §6). Run through .remote/e2e.sh, which
// reseeds the test stack and starts the Playwright container on the Docker
// host. Never point E2E_BASE_URL at a production instance: the workflows
// write data.
import { defineConfig, devices } from '@playwright/test';

const baseURL = process.env.E2E_BASE_URL ?? 'http://192.168.100.184:8080';
const viewports = {
    phone: { width: 390, height: 844 },
    tablet: { width: 820, height: 1180 },
    desktop: { width: 1440, height: 900 },
};
// Variants come with the Transition tokens (phase 1); until then only the current look.
const variants = (process.env.E2E_VARIANTS ?? 'current').split(',');

export default defineConfig({
    testDir: 'tests/e2e',
    outputDir: 'storage/e2e/results',
    timeout: 60_000,
    fullyParallel: false,
    workers: 1,
    retries: 0,
    reporter: [['list'], ['html', { outputFolder: 'storage/e2e/report', open: 'never' }], ['json', { outputFile: 'storage/e2e/results.json' }]],
    use: {
        baseURL,
        locale: 'fr-FR',
        timezoneId: 'Europe/Paris',
        reducedMotion: 'reduce',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'setup', testMatch: /support\/auth\.setup\.ts/ },
        ...variants.flatMap((variant) => Object.entries(viewports).map(([size, viewport]) => ({
            name: `${variant}-${size}`,
            dependencies: ['setup'],
            testIgnore: /support\//,
            use: { ...devices['Desktop Chrome'], viewport, isMobile: size === 'phone', hasTouch: size !== 'desktop', colorScheme: variant === 'nuit' ? 'dark' as const : 'light' as const },
            metadata: { variant, size },
        }))),
    ],
});

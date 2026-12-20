import { defineConfig, devices } from '@playwright/test';

/**
 * Browser end-to-end tests. They run against the full Docker Compose stack
 * (frontend -> PHP API -> ML service), never against mocks.
 *   E2E_WEB_URL=http://localhost npx playwright test
 */
export default defineConfig({
  testDir: './e2e',
  timeout: 60_000,
  retries: process.env['CI'] ? 1 : 0,
  reporter: [['list'], ['html', { outputFolder: 'playwright-report', open: 'never' }]],
  use: {
    baseURL: process.env['E2E_WEB_URL'] ?? 'http://localhost',
    screenshot: 'on',
    trace: 'retain-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});

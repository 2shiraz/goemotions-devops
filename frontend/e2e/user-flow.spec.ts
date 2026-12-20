import { expect, test } from '@playwright/test';

const password = 'e2e-secret-123';

test.describe.configure({ mode: 'serial' });

test('visitor can browse the public catalog of sentiment classes', async ({ page }) => {
  await page.goto('/classes');
  await expect(page.getByRole('heading', { name: 'Sentiment classes' })).toBeVisible();
  const catalog = page.getByTestId('catalog');
  for (const name of ['Positive', 'Negative', 'Ambiguous', 'Neutral']) {
    await expect(catalog.getByRole('heading', { name })).toBeVisible();
  }
  await expect(catalog).toContainText('curiosity');
});

test('protected pages redirect to login', async ({ page }) => {
  await page.goto('/history');
  await expect(page).toHaveURL(/\/login\?returnUrl=%2Fhistory/);
});

test('register, predict, review history, log out and log back in', async ({ page }, testInfo) => {
  const email = `ui-${Date.now()}@example.com`;

  // Registration
  await page.goto('/register');
  await expect(page.getByRole('heading', { name: 'Create an account' })).toBeVisible();
  await page.getByLabel('Name').fill('Playwright User');
  await page.getByLabel('Email').fill(email);
  await page.getByLabel(/Password/).fill(password);
  await page.getByRole('button', { name: 'Create account' }).click();
  await expect(page.getByTestId('current-user')).toHaveText('Playwright User');

  // Research inference through PHP -> ML service
  await page.getByRole('button', { name: 'I am extremely proud and happy about this result!' }).click();
  await page.getByRole('button', { name: 'Predict sentiment' }).click();
  await expect(page.getByTestId('prediction-label')).toHaveText('Positive');
  await expect(page.locator('.scores li')).toHaveCount(4);
  await page.screenshot({ path: testInfo.outputPath('prediction.png'), fullPage: true });

  await page.getByLabel('Comment text').fill('This is disappointing and makes me angry.');
  await page.getByRole('button', { name: 'Predict sentiment' }).click();
  await expect(page.getByTestId('prediction-label')).toHaveText('Negative');

  // Stored records: list and detail
  await page.getByRole('link', { name: 'History' }).click();
  const rows = page.getByTestId('history-table').locator('tbody tr');
  await expect(rows).toHaveCount(2);
  await expect(rows.first()).toContainText('Negative');
  await page.screenshot({ path: testInfo.outputPath('history.png'), fullPage: true });

  await rows.last().getByRole('link').click();
  await expect(page.getByTestId('history-detail')).toContainText('I am extremely proud and happy about this result!');
  await expect(page.getByTestId('history-detail')).toContainText('Positive');

  // Logout and login
  await page.getByRole('button', { name: 'Log out' }).click();
  await expect(page).toHaveURL(/\/login/);
  await expect(page.getByRole('heading', { name: 'Log in' })).toBeVisible();
  await page.getByLabel('Email').fill(email);
  await page.getByLabel('Password').fill(password);
  await expect(page.getByLabel('Email')).toHaveValue(email);
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page.getByTestId('current-user')).toHaveText('Playwright User');
  await page.getByRole('link', { name: 'History' }).click();
  await expect(page.getByTestId('history-table').locator('tbody tr')).toHaveCount(2);
});

test('wrong password shows an error', async ({ page }) => {
  await page.goto('/login');
  await expect(page.getByRole('heading', { name: 'Log in' })).toBeVisible();
  await page.getByLabel('Email').fill('nobody@example.com');
  await page.getByLabel('Password').fill('not-the-password');
  await page.getByRole('button', { name: 'Log in' }).click();
  await expect(page.getByRole('alert')).toContainText('Invalid email or password');
});

import { test, expect } from '@playwright/test';

const hero = (page) => page.getByRole('region', { name: 'Current conditions' });
const search = (page) => page.getByRole('searchbox', { name: 'Search for a city' });
const places = (page) => page.getByRole('list', { name: 'Places' });

test('the page opens on London with every section', async ({ page }) => {
    await page.goto('/');

    await expect(hero(page)).toContainText('London');
    await expect(hero(page)).toContainText('7°');
    await expect(hero(page)).toContainText('Light rain');
    await expect(page.getByRole('list', { name: 'Hourly forecast, scrolls sideways' }).getByRole('listitem')).toHaveCount(12);
    await expect(page.getByRole('region', { name: 'Details' })).toContainText('South-west, gusts 32');
    await expect(page.getByRole('heading', { name: 'Next 10 days' })).toBeVisible();
});

test('picking a searched place updates the URL and the forecast without a reload', async ({ page }) => {
    await page.goto('/');
    await page.evaluate(() => (window.notReloaded = true));

    await search(page).fill('Tok');
    await places(page).getByRole('button', { name: 'Tokyo, Tokyo, Japan' }).click();

    await expect(page).toHaveURL(/lat=35\.6895&lon=139\.69171&place=Tokyo/);
    await expect(hero(page)).toContainText('Tokyo');
    expect(await page.evaluate(() => window.notReloaded)).toBe(true);
});

test('search results close on an outside click or Escape and reopen from the box', async ({ page }) => {
    await page.goto('/');
    await search(page).fill('Lon');
    await expect(places(page)).toBeVisible();

    await page.getByRole('heading', { name: 'Hourly' }).click();
    await expect(places(page)).toBeHidden();

    await search(page).click();
    await expect(places(page)).toBeVisible();

    await search(page).press('Escape');
    await expect(places(page)).toBeHidden();
});

test('°F switches every temperature and survives a reload', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: '°F' }).click();

    await expect(page.getByRole('button', { name: '°F' })).toHaveAttribute('aria-pressed', 'true');
    await expect(hero(page)).toContainText('45°');
    await expect(hero(page)).toContainText('Feels like 39°');
    await expect(page.getByRole('region', { name: 'Details' })).toContainText('Dew point 41°');

    await page.reload();

    await expect(hero(page)).toContainText('45°');
    await expect(page.getByRole('button', { name: '°F' })).toHaveAttribute('aria-pressed', 'true');
});

test('a shared link opens on its place', async ({ page }) => {
    await page.goto('/?lat=35.6895&lon=139.69171&place=Tokyo');

    await expect(hero(page)).toContainText('Tokyo');
});

import { expect, type Page } from '@playwright/test';
import type { E2EUserKey } from './credentials';
import { getCredentials } from './credentials';

export async function loginAs(page: Page, user: E2EUserKey) {
  const { login, senha } = getCredentials(user);
  await page.goto('/auth/login');
  await page.locator('input[name="login"]').fill(login);
  await page.locator('input[name="senha"]').fill(senha);
  await page.getByRole('button', { name: /Entrar/i }).click();
  await expect(page).toHaveURL(/\/dashboard$/);
  await expect(
    page.getByRole('heading', { name: /Dashboard/i }).first(),
  ).toBeVisible();
}

export async function logout(page: Page) {
  await page
    .locator('.navbar button.dropdown-toggle')
    .filter({ has: page.locator('.fa-user') })
    .click();
  await page.getByRole('link', { name: /Sair/i }).click();
  await expect(page).toHaveURL(/\/auth\/login/);
}

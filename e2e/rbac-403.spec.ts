import { expect, test } from '@playwright/test';
import { loginAs } from './helpers/auth';

test.describe('RBAC — páginas proibidas', () => {
  test('gabinete não acessa Usuários', async ({ page }) => {
    await loginAs(page, 'gabinete');
    await page.goto('/usuarios');
    await expect(
      page.getByRole('heading', { name: 'Acesso Negado' }),
    ).toBeVisible();
  });

  test('sec_monitoramento não acessa Usuários', async ({ page }) => {
    await loginAs(page, 'sec_monitoramento');
    await page.goto('/usuarios');
    await expect(
      page.getByRole('heading', { name: 'Acesso Negado' }),
    ).toBeVisible();
  });

  test('sec_diaria não acessa criação de viagem', async ({ page }) => {
    await loginAs(page, 'sec_diaria');
    await page.goto('/viagens/create');
    await expect(
      page.getByRole('heading', { name: 'Acesso Negado' }),
    ).toBeVisible();
  });

  test('sec_ambulancia não acessa Servidores Públicos', async ({ page }) => {
    await loginAs(page, 'sec_ambulancia');
    await page.goto('/servidores_publicos');
    await expect(
      page.getByRole('heading', { name: 'Acesso Negado' }),
    ).toBeVisible();
  });
});

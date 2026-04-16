import { expect, test } from '@playwright/test';
import { loginAs } from './helpers/auth';

test.describe('Menu e contexto por perfil', () => {
  test('admin vê Usuários e Logs do Sistema', async ({ page }) => {
    await loginAs(page, 'admin');
    await expect(
      page.getByRole('link', { name: 'Usuários' }),
    ).toBeVisible();
    await expect(
      page.getByRole('link', { name: 'Logs do Sistema' }),
    ).toBeVisible();
  });

  test('sec_agendamento: contexto carros/vans, Servidores Públicos e Nova Viagem', async ({
    page,
  }) => {
    await loginAs(page, 'sec_agendamento');
    await expect(page.getByText(/carros e vans/i)).toBeVisible();
    await expect(
      page.getByRole('link', { name: 'Servidores Públicos' }),
    ).toBeVisible();
    await page.getByRole('link', { name: 'Viagens' }).click();
    await expect(
      page.getByRole('link', { name: /Nova Viagem/i }),
    ).toBeVisible();
  });

  test('sec_ambulancia: contexto ambulância e sem Servidores Públicos no menu', async ({
    page,
  }) => {
    await loginAs(page, 'sec_ambulancia');
    await expect(page.getByText(/ambulância/i).first()).toBeVisible();
    await expect(
      page.getByRole('link', { name: 'Servidores Públicos' }),
    ).toHaveCount(0);
  });

  test('sec_diaria: sem botão Nova Viagem na listagem', async ({ page }) => {
    await loginAs(page, 'sec_diaria');
    await page.getByRole('link', { name: 'Viagens' }).click();
    await expect(
      page.getByRole('link', { name: /Nova Viagem/i }),
    ).toHaveCount(0);
  });

  test('gabinete: sem menu Usuários e listagem de viagens acessível', async ({
    page,
  }) => {
    await loginAs(page, 'gabinete');
    await expect(page.getByRole('link', { name: 'Usuários' })).toHaveCount(0);
    await page.getByRole('link', { name: 'Viagens' }).click();
    await expect(
      page.getByRole('heading', { name: /Viagens/i }).first(),
    ).toBeVisible();
  });

  test('sec_monitoramento: sem menu Usuários', async ({ page }) => {
    await loginAs(page, 'sec_monitoramento');
    await expect(page.getByRole('link', { name: 'Usuários' })).toHaveCount(0);
    await page.getByRole('link', { name: 'Viagens' }).click();
    await expect(
      page.getByRole('heading', { name: /Viagens/i }).first(),
    ).toBeVisible();
  });
});

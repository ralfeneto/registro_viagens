import { expect, test } from '@playwright/test';
import { loginAs, logout } from './helpers/auth';

test.describe('Autenticação', () => {
  test('visitante acessando dashboard é redirecionado ao login', async ({
    page,
  }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/auth\/login/);
  });

  test('login inválido exibe mensagem e permanece na tela de login', async ({
    page,
  }) => {
    await page.goto('/auth/login');
    await page.locator('input[name="login"]').fill('usuario_inexistente');
    await page.locator('input[name="senha"]').fill('senha_errada');
    await page.getByRole('button', { name: /Entrar/i }).click();
    await expect(page).toHaveURL(/\/auth\/login/);
    await expect(
      page.getByText(/Login ou senha incorretos/i),
    ).toBeVisible();
  });

  test('login válido e logout', async ({ page }) => {
    await loginAs(page, 'admin');
    await logout(page);
  });
});

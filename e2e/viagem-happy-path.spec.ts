import { expect, test } from '@playwright/test';
import { loginAs } from './helpers/auth';
import { addDaysIso } from './helpers/date';

test.describe('Fluxo opcional: nova viagem (sec_agendamento)', () => {
  test('cadastra viagem quando há veículo e motorista disponíveis', async ({
    page,
  }) => {
    await loginAs(page, 'sec_agendamento');
    await page.goto('/viagens/create');

    const veiculoSelect = page.locator('#veiculo_id');
    const motoristaSelect = page.locator('#motorista_id');

    const qVeiculos = await veiculoSelect
      .locator('option[value]:not([value=""])')
      .count();
    const qMotoristas = await motoristaSelect
      .locator('option[value]:not([value=""])')
      .count();

    test.skip(
      qVeiculos === 0 || qMotoristas === 0,
      'Cadastre ao menos um veículo (carro/van) e um motorista compatível para este perfil.',
    );

    await veiculoSelect.selectOption({ index: 1 });
    await motoristaSelect.selectOption({ index: 1 });

    await page.locator('#data_viagem').fill(addDaysIso(45));
    await page.locator('input[name="horario_saida_previsto"]').fill('08:30');
    await page      .locator('select[name="destino_final_diaria"]')
      .selectOption({ value: 'SAO PAULO' });

    await page.locator('input[name="pacientes[0][nome]"]').fill('Paciente E2E');
    await page.locator('input[name="pacientes[0][cpf_rg]"]').fill('12345678901');
    await page.locator('input[name="pacientes[0][telefone]"]').fill('11999990000');
    await page
      .locator('input[name="pacientes[0][horario_consulta]"]')
      .fill('14:00');
    await page
      .locator('input[name="pacientes[0][ponto_espera]"]')
      .fill('Centro');
    await page
      .locator('input[name="pacientes[0][local_consulta]"]')
      .fill('Hospital teste');

    await page.locator('#btnSalvarViagem').click();

    await expect(page).toHaveURL(/\/viagens\/view\/\d+/);
    await expect(
      page.getByRole('heading', { level: 4 }).filter({ hasText: /^Viagem: / }),
    ).toBeVisible();
  });
});

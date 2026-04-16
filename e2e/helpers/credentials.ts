/**
 * Credenciais E2E: variáveis de ambiente ou padrões do install.php (ambiente local).
 */
export type E2EUserKey =
  | 'admin'
  | 'sec_agendamento'
  | 'sec_ambulancia'
  | 'sec_diaria'
  | 'sec_monitoramento'
  | 'gabinete';

const trimOr = (v: string | undefined, fallback: string) => {
  const t = (v ?? '').trim();
  return t !== '' ? t : fallback;
};

export function getCredentials(key: E2EUserKey): { login: string; senha: string } {
  switch (key) {
    case 'admin':
      return {
        login: trimOr(process.env.E2E_ADMIN_LOGIN, 'ralfeneto'),
        senha: trimOr(process.env.E2E_ADMIN_SENHA, '19750912'),
      };
    case 'sec_agendamento':
      return {
        login: trimOr(process.env.E2E_SEC_AGENDAMENTO_LOGIN, 'bruno'),
        senha: trimOr(process.env.E2E_SEC_AGENDAMENTO_SENHA, '1234'),
      };
    case 'sec_ambulancia':
      return {
        login: trimOr(process.env.E2E_SEC_AMBULANCIA_LOGIN, 'ambu'),
        senha: trimOr(process.env.E2E_SEC_AMBULANCIA_SENHA, '5678'),
      };
    case 'sec_diaria':
      return {
        login: trimOr(process.env.E2E_SEC_DIARIA_LOGIN, 'cintia'),
        senha: trimOr(process.env.E2E_SEC_DIARIA_SENHA, '5678'),
      };
    case 'sec_monitoramento':
      return {
        login: trimOr(process.env.E2E_SEC_MONITORAMENTO_LOGIN, 'bruna'),
        senha: trimOr(process.env.E2E_SEC_MONITORAMENTO_SENHA, '1234'),
      };
    case 'gabinete':
      return {
        login: trimOr(process.env.E2E_GABINETE_LOGIN, 'gabinete'),
        senha: trimOr(process.env.E2E_GABINETE_SENHA, '1234'),
      };
    default: {
      const _exhaustive: never = key;
      return _exhaustive;
    }
  }
}

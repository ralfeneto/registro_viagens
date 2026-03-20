# Casos de Uso e Testes por Perfil

## Regra do Admin (bypass)

**A regra que vale para Cintia e para os outros usuários NÃO vale para o admin.**  
O admin pode editar e fazer o que os demais não podem: em caso de erro ou travamento do sistema, o admin entra na viagem (ou em motorista/veículo), altera status ou dados e desbloqueia o fluxo, como um "bypass".

- **Viagem – Editar:** Admin pode escolher **qualquer status** (Agendada, Liberada, Em andamento, Finalizada, Cancelada, etc.). Cintia é obrigada a dar “cartada final” (status final) e não pode escolher Liberada.
- **Viagem – Excluir:** Só o admin pode excluir viagens.
- **Usuários / Logs:** Apenas admin acessa.

---

## Perfis e casos de uso

### 1. Admin (Ralfeneto / usuário maior)

| Caso de uso | O que pode | O que NÃO pode (ou não se aplica) |
|-------------|------------|-------------------------------------|
| Login | Acessar com qualquer usuário admin | - |
| Dashboard | Ver tudo; alertas de viagens + novo motorista + novo veículo | - |
| Viagens – Listar | Ver todas as viagens (carro, van, ambulância) | - |
| Viagens – Nova | Criar viagem para qualquer tipo de veículo | - |
| Viagens – Editar | Editar qualquer campo; **alterar status para qualquer um** (bypass); preencher diária se quiser | - |
| Viagens – Excluir | Excluir viagem | - |
| Veículos | CRUD completo (carro, van, ambulância) | - |
| Motoristas | CRUD completo; marcar “exclusivo ambulância” ou não | - |
| Usuários | CRUD, resetar senha | - |
| Logs | Ver logs do sistema | - |
| PDF | Ver PDF de qualquer viagem | - |

**Fluxo de teste sugerido (admin):**
1. Login como admin.
2. Criar uma viagem (qualquer tipo).
3. Editar a viagem e mudar o status para Liberada, depois para Em andamento, depois para Finalizada (sem ser bloqueado).
4. Editar uma viagem finalizada e voltar status para Agendada (bypass para “desfazer” travamento).
5. Excluir uma viagem de teste.
6. Cadastrar motorista e veículo; ver alertas “Novo motorista” / “Novo veículo” no sino.

---

### 2. Secretaria de Agendamento (Bruno – carros e vans)

| Caso de uso | O que pode | O que NÃO pode |
|-------------|------------|----------------|
| Login | Acessar | - |
| Dashboard | Ver contexto “carros e vans”; alertas só de viagens (carro/van) | Alertas de ambulância; novo motorista/veículo |
| Viagens | Listar, criar, editar, ver viagens **de carro e van** | Ver/criar/editar viagens de ambulância; excluir |
| Viagens – Editar | Trocar motorista, veículo, dados da viagem; status dentro do fluxo (não “cartada final” como Cintia) | Colocar status Liberada de forma indevida; excluir |
| Veículos | Listar, criar, editar **só carro e van** | Criar/editar ambulância |
| Motoristas | Listar, criar, editar motoristas **não exclusivos de ambulância** | Editar motorista “exclusivo ambulância” |

**Fluxo de teste sugerido (sec_agendamento):**
1. Login como sec_agendamento.
2. Criar viagem escolhendo só veículo carro/van e motorista não exclusivo de ambulância.
3. Tentar criar viagem com ambulância ou motorista exclusivo ambulância → deve bloquear com mensagem clara.
4. Editar viagem (trocar motorista/veículo, horários); salvar e ver dados preservados após erro (old input).
5. Ver alertas no sino apenas de viagens carro/van do dia.

---

### 3. Secretaria de Ambulância (Ambu)

| Caso de uso | O que pode | O que NÃO pode |
|-------------|------------|----------------|
| Login | Acessar | - |
| Dashboard | Ver contexto “ambulâncias”; alertas só de viagens de ambulância | Alertas de carro/van; novo motorista/veículo |
| Viagens | Listar, criar, editar, ver viagens **de ambulância** | Ver/criar/editar viagens de carro/van; excluir |
| Veículos | Listar, criar, editar **só ambulância** | Criar/editar carro ou van |
| Motoristas | Listar, criar, editar motoristas (incl. exclusivo ambulância) | - |

**Fluxo de teste sugerido (sec_ambulancia):**
1. Login como sec_ambulancia.
2. Criar viagem só com veículo ambulância e motorista (exclusivo ou não, conforme regra).
3. Tentar criar viagem com carro/van → deve bloquear.
4. Cadastrar veículo tipo ambulância; tentar cadastrar carro → deve bloquear.
5. Ver alertas no sino apenas de viagens de ambulância do dia.

---

### 4. Secretaria de Diária (Cintia)

| Caso de uso | O que pode | O que NÃO pode |
|-------------|------------|----------------|
| Login | Acessar | - |
| Dashboard | Ver viagens; alertas (conforme implementado) | Nova viagem |
| Viagens – Listar | Ver lista com “pendentes” e “já fechadas” | Botão “Nova Viagem” |
| Viagens – Editar | Preencher horário retorno real, KM retorno, diária; **obrigatório escolher status final** (Finalizada, Cancelada, Não Concluída, Reagendamento, etc.); observações opcional | Escolher status Liberada; deixar status em branco; para Finalizada, deixar diária em branco |
| Viagens – Ver | Visualizar viagem | Excluir; criar |
| Veículos / Motoristas | Apenas listar e ver | Criar, editar |

**Fluxo de teste sugerido (sec_diaria):**
1. Login como sec_diaria.
2. Abrir uma viagem “pendente” (agendada/liberada/em andamento ou finalizada sem KM/diária).
3. Tentar salvar sem escolher status → deve pedir “cartada final”.
4. Tentar escolher status “Liberada” → deve bloquear com mensagem.
5. Escolher “Finalizada”, preencher retorno real, KM retorno, valor e qtd diária → salvar com sucesso.
6. Escolher “Cancelada” e salvar → não deve pedir diária.
7. Provocar erro (ex.: KM retorno < KM saída) e conferir se os campos preenchidos permanecem (old input).

---

### 5. Gabinete

| Caso de uso | O que pode | O que NÃO pode |
|-------------|------------|----------------|
| Viagens | Listar, ver, PDF | Criar, editar, excluir |
| Veículos / Motoristas | Listar, ver | Criar, editar, excluir |
| Alertas | Alertas de viagens (cronograma do dia) | Novo motorista/veículo; editar |

**Fluxo de teste:** Login → Dashboard → Viagens (só leitura) → Ver e PDF; conferir alertas só de viagens.

---

### 6. Secretário de Monitoramento

| Caso de uso | O que pode | O que NÃO pode |
|-------------|------------|----------------|
| Viagens | Listar, ver, PDF | Criar, editar, excluir |
| Veículos / Motoristas | Listar, ver | Criar, editar |
| Alertas | Viagens e cronograma do dia (atrasos, etc.) | Novo motorista/veículo |

**Fluxo de teste:** Idem Gabinete; foco em alertas de atrasos e ocorrências do dia.

---

## Checklist de testes manuais (resumo)

- [ ] **Admin:** Login → criar viagem → editar e mudar status para qualquer um (bypass) → excluir viagem → cadastrar motorista/veículo e ver alertas.
- [ ] **sec_agendamento:** Login → criar viagem carro/van → tentar ambulância (deve bloquear) → editar viagem → old input após erro.
- [ ] **sec_ambulancia:** Login → criar viagem ambulância → tentar carro/van (deve bloquear) → cadastrar só ambulância.
- [ ] **sec_diaria:** Login → editar viagem pendente → obrigatoriedade de status final → não permitir Liberada → Finalizada com diária e KM → Cancelada sem diária → old input após erro.
- [ ] **gabinete / sec_monitoramento:** Login → só leitura em viagens/veículos/motoristas → alertas só de viagens.

---

## Possíveis erros / pontos a verificar

1. **Tabela `alertas_lidos`:** Se a migration não foi executada, o sino de alertas pode não marcar como lido ao clicar. Executar `database/migration_alertas_lidos.sql`.
2. **Coluna `apenas_ambulancia` (motoristas):** Se a migration de motoristas não foi aplicada, sec_ambulancia ao cadastrar motorista pode dar erro de coluna. Executar `database/migration_apenas_ambulancia.sql`.
3. **Cintia – lista “pendentes” vs “fechadas”:** Se não houver viagens pendentes, a tabela “Viagens aguardando seu fechamento” pode ficar vazia; conferir se “Viagens já fechadas” aparece corretamente.
4. **Admin – editar viagem sem preencher diária:** Se admin colocar status Finalizada mas não preencher valor/qtd diária, o sistema grava null (bypass). Se for desejado obrigar diária para finalizada mesmo para admin, seria preciso tratar em código.
5. **Conflito motorista/veículo na mesma data:** Ao criar ou editar viagem, o sistema verifica conflito; mensagem deve aparecer e old input preservado para sec_agendamento/sec_ambulancia.
6. **Horário consulta > horário saída previsto:** Validação ao salvar; mensagem clara e old input preservado.
7. **PDF – perfil:** sec_agendamento não deve abrir PDF de viagem de ambulância (e vice-versa); admin abre qualquer um. Conferir se o link do PDF não vaza para outro perfil.

Se algo falhar em um dos fluxos acima, anote o perfil, a tela e a mensagem de erro para ajuste no código.

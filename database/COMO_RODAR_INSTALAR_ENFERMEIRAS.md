# Como rodar `INSTALAR_ENFERMEIRAS.sql`

Este script cria a tabela `viagem_enfermeiras` (se não existir) e garante as colunas `telefone` e `tipo_profissional` em `enfermeiras` (compatível com bases antigas).

## Pré-requisitos

- MySQL/MariaDB do XAMPP em execução.
- Banco de dados do sistema (por padrão `registro_viagens`) já criado.
- Se o nome do banco for outro, edite a linha `USE registro_viagens;` no arquivo SQL antes de executar.

## Opção A – phpMyAdmin

1. Abra `http://localhost/phpmyadmin` (ajuste porta se necessário).
2. Selecione o banco **registro_viagens** no menu lateral.
3. Aba **SQL**.
4. Copie todo o conteúdo de `INSTALAR_ENFERMEIRAS.sql` e cole na área de texto.
5. Clique em **Executar**.

## Opção B – Linha de comando (XAMPP, Windows)

```text
cd C:\xampp\mysql\bin
mysql.exe -u root -p registro_viagens < C:\xampp\htdocs\registro_viagens\database\INSTALAR_ENFERMEIRAS.sql
```

(Senha vazia no XAMPP padrão: pressione Enter após `-p`.)

## Após executar

- Visualizar ficha de enfermeira deve listar viagens vinculadas (sem erro de tabela inexistente).
- Cadastro de enfermeira grava **Tipo Profissional** (Enfermeira / Técnica em Enfermagem).

---

# Como os perfis se comportam

| Perfil (`usuarios.perfil`) | Veículos na viagem | Enfermeira na tela de viagem | Observação |
|----------------------------|-------------------|------------------------------|------------|
| `sec_agendamento` (ex.: Bruno) | Apenas **carro** e **van** | Bloco **oculto** (cadastro só “normal”) | Não vê ambulância; servidor não exige enfermeira. |
| `sec_ambulancia` | Apenas **ambulância** | Bloco **visível**; obrigatório ao salvar | Motorista exclusivo ambulância + 1 profissional. |
| `admin` (ex.: ralfeneto) | **Carro, van e ambulância** | Bloco visível quando há ambulância na lista | Acesso total + menu **Enfermeiras** + demais módulos. |
| Demais (diária, gabinete, etc.) | Conforme `Auth::tiposVeiculoPermitidos()` | Igual admin na criação se tiver ambulância na lista | Ver `helpers/Auth.php`. |

Código de referência:

- Filtro de tipos de veículo: `helpers/Auth.php` → `tiposVeiculoPermitidos()`.
- Regras de ambulância (enfermeira, motorista): `controllers/ViagemController.php`.
- Permissões admin incluem `enfermeiras`: `helpers/Permissions.php`.

---

## Checklist manual de testes

1. **Admin:** login → menu Enfermeiras abre; Nova Viagem lista carro, van e ambulância; com ambulância, select de enfermeira obrigatório.
2. **Bruno (`sec_agendamento`):** Nova Viagem só carro/van; **sem** bloco de enfermeira.
3. **Ambulância:** só ambulância no veículo; enfermeira obrigatória; PDF motorista / PDF enfermeira quando aplicável.

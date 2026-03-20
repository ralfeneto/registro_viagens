# Sistema de Controle de Viagens

**Prefeitura Municipal de Barra do Chapéu - Secretaria Municipal de Saúde**

Sistema web para controle e registro de viagens de veículos da secretaria de saúde.

## Requisitos

- XAMPP (Apache + MySQL + PHP 7.4+)
- Composer (para instalar Dompdf)

## Instalação

1. Copie a pasta `registro_viagens` para `C:\xampp\htdocs\`
2. Inicie o Apache e MySQL no XAMPP
3. Instale dependências: `composer install`
4. Acesse `http://localhost/registro_viagens/install.php`
5. Clique em "Instalar Sistema"
6. Coloque o arquivo `cabecalho.png` (timbre da prefeitura) na pasta `imagens/`
7. Acesse `http://localhost/registro_viagens/`

**Banco já instalado antes?** Execute no phpMyAdmin o arquivo `database/migration_apenas_ambulancia.sql` para criar a coluna `apenas_ambulancia` em `motoristas` (motoristas só de ambulância).

## Usuários Iniciais

| Login      | Senha     | Perfil                  |
|------------|-----------|-------------------------|
| ralfeneto  | ********  | Administrador           |
| bruno      | 1234      | Sec. Agendamento        |
| ambu       | 5678      | Sec. Ambulância         |
| cintia     | 5678      | Sec. Diária             |
| bruna      | 1234      | Sec. Monitoramento      |

## Estrutura

```
registro_viagens/
├── config/        - Configurações (banco, app)
├── controllers/   - Controllers MVC
├── core/          - Framework base (Controller, Model)
├── database/      - Schema SQL
├── helpers/       - Auth, Logger, Permissions
├── models/        - Models de dados
├── views/         - Templates HTML
├── assets/        - CSS e JavaScript
├── imagens/       - Timbre da prefeitura
└── vendor/        - Dompdf (via Composer)
```

<?php
/**
 * Configurações gerais do sistema
 */

define('APP_NAME', 'Sistema de Controle de Viagens');
define('APP_VERSION', '1.0.0');
define('APP_PREFEITURA', 'Prefeitura Municipal de Barra do Chapéu');
define('APP_SECRETARIA', 'Secretaria Municipal de Saúde');
define('BASE_URL', '/registro_viagens');
define('BASE_PATH', __DIR__ . '/..');

// Chefe de Transporte (assinatura no PDF)
define('CHEFE_TRANSPORTE_NOME', 'Marcos Dias da Silva');
define('CHEFE_TRANSPORTE_CARGO', 'Chefe de Transporte');

// Secretária de Saúde (assinatura no PDF)
define('SEC_SAUDE_NOME', 'Valdirene Conceição');
define('SEC_SAUDE_CARGO', 'Secretária Municipal de Saúde');

// Texto legal da confirmação de viagem
define('TEXTO_CONFIRMACAO', 'CONFIRMAÇÃO DE REALIZAÇÃO DA VIAGEM: Declaramos que as viagens foram realizadas de Acordo com o requerimento, conforme certificado/declaração de comparecimento anexada, na forma do § 2º do art. 5º da Lei Municipal nº 076 de 10 de março de 2023.');

// Município padrão
define('MUNICIPIO_PADRAO', 'Barra do Chapéu');

// UFESP atual (usada para cálculo de diárias)
define('UFESP_ATUAL', 38.42);

// Perfis do sistema
define('PERFIS', [
    'admin'             => 'Administrador',
    'sec_agendamento'   => 'Secretaria de Agendamento',
    'sec_ambulancia'    => 'Secretaria de Ambulância',
    'sec_diaria'        => 'Secretaria de Diária',
    'gabinete'          => 'Gabinete',
    'sec_monitoramento' => 'Secretário de Monitoramento',
]);

// Status de viagem
define('STATUS_VIAGEM', [
    'agendada'       => ['label' => 'Agendada/Liberada', 'cor' => 'primary'],
    'liberada'       => ['label' => 'Agendada/Liberada', 'cor' => 'primary'],
    'em_andamento'   => ['label' => 'Em Andamento',    'cor' => 'warning'],
    'finalizada'     => ['label' => 'Finalizada',      'cor' => 'success'],
    'cancelada'      => ['label' => 'Cancelada',       'cor' => 'danger'],
    'nao_concluida'  => ['label' => 'Não Concluída',   'cor' => 'dark'],
    'desmarcada'     => ['label' => 'Desmarcada',       'cor' => 'secondary'],
    'reagendamento'  => ['label' => 'Reagendamento',   'cor' => 'purple'],
]);

// Tipos de veículo
define('TIPOS_VEICULO', [
    'carro'      => 'Carro',
    'van'        => 'Van',
    'ambulancia' => 'Ambulância',
]);

// Status de veículo
define('STATUS_VEICULO', [
    'disponivel'  => 'Disponível',
    'em_viagem'   => 'Em Viagem',
    'manutencao'  => 'Manutenção',
    'inativo'     => 'Inativo',
]);

// Status de motorista
define('STATUS_MOTORISTA', [
    'ativo'      => 'Ativo',
    'desativado' => 'Desativado',
    'ferias'     => 'Férias',
]);

// Categoria profissional (legado) - enfermeiras / técnicas em enfermagem
// Mantida por compatibilidade enquanto o código migra para `tipo_profissional`.
define('CATEGORIA_ENFERMEIRA', [
    'enfermeira'         => 'Enfermeira',
    'tecnica'           => 'Técnica em Enfermagem',
    'tecnica_enfermagem' => 'Técnica em Enfermagem',
]);

// Tipo profissional (fonte de verdade no banco real)
define('TIPO_PROFISSIONAL_ENFERMEIRA', [
    'enfermeira'          => 'Enfermeira',
    'tecnica'            => 'Técnica em Enfermagem',
    // 'tecnica_enfermagem' é legado (compatibilidade): manter em CATEGORIA_ENFERMEIRA,
    // mas o select deve exibir apenas uma opção.
]);

function labelTipoProfissionalEnfermeira($valor): string
{
    $map = TIPO_PROFISSIONAL_ENFERMEIRA;
    return $map[$valor] ?? 'Enfermeira';
}

// Sessão
define('SESSION_LIFETIME', 3600); // 1 hora

// Tabela fixa de UFESP por destino final x tipo de veículo
// Chaves das cidades em maiúsculas e sem acentos (ex.: SAO PAULO).
// Valores para 'carro' podem ser quebrados (ex.: 3.60, 2.50, 1.50).
define('ROTAS_UFESP', [
    // Faixa 1/2/3 (SP e região) - carro = 3.60
    'SAO PAULO'    => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
    'CABREUVA'     => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
    'BOTUCATU'     => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
    'BAURU'        => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
    'JAU'          => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
    'CAMPINAS'     => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],

    // Faixa 1/2/3 (médio) - carro = 2.50
    'SOROCABA'     => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'TATUI'        => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'ITU'          => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'SALTO'        => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'INDAIATUBA'   => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'ITAPETININGA' => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'REGISTRO'     => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],
    'CURITIBA'     => ['ambulancia' => 3.00, 'van' => 3.00, 'carro' => 2.50],

    // Faixa 1/2/3 (perto) - carro = 1.50
    'ITAPEVA'      => ['ambulancia' => 2.00, 'van' => 2.00, 'carro' => 1.50],
    'CAPAO BONITO' => ['ambulancia' => 2.00, 'van' => 2.00, 'carro' => 1.50],
    // Se Barretos tiver valor diferente, ajustamos aqui conforme sua tabela.
    'BARRETOS'     => ['ambulancia' => 4.00, 'van' => 4.00, 'carro' => 3.60],
]);

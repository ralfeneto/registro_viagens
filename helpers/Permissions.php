<?php
/**
 * Controle de permissões por perfil.
 *
 * ADMIN (bypass): as regras que valem para Cintia e demais usuários NÃO se aplicam ao admin.
 * O admin pode editar viagens com qualquer status, alterar o que outros não podem e desfazer
 * travamentos/erros do fluxo (ex.: voltar status para agendada, liberada, em_andamento).
 */
class Permissions {
    private const LOGINS_CADASTRO_EXCECAO = ['bruna', 'alisson'];

    /**
     * Define quais controllers/actions cada perfil pode acessar
     */
    private static $permissions = [
        'admin' => [
            'dashboard'   => '*',
            'usuarios'    => '*',
            'veiculos'    => '*',
            'motoristas'  => '*',
            'servidores_publicos' => '*',
            'viagens'     => '*',
            'enfermeiras' => ['index', 'create', 'store', 'edit', 'update', 'view', 'delete'],
            'anexos'      => '*',
            'logs'        => '*',
            'pdf'         => '*',
            'api'         => '*',
        ],
        'sec_agendamento' => [
            'dashboard'  => ['index'],
            'veiculos'   => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'motoristas' => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'servidores_publicos' => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'viagens'    => ['index', 'create', 'store', 'edit', 'update', 'view'],
            'pdf'        => ['viagem', 'protocolo'],
            'api'        => '*',
        ],
        'sec_ambulancia' => [
            'dashboard'  => ['index'],
            'veiculos'   => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'motoristas' => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'viagens'    => ['index', 'create', 'store', 'edit', 'update', 'view'],
            'pdf'        => ['viagem', 'protocolo'],
            'enfermeiras'=> ['index', 'create', 'store', 'edit', 'update', 'view', 'delete'],
            'api'        => '*',
        ],
        'sec_diaria' => [
            'dashboard'  => ['index'],
            'veiculos'   => ['index', 'view'],
            'motoristas' => ['index', 'view'],
            'servidores_publicos' => ['index', 'view', 'create', 'store', 'edit', 'update'],
            'viagens'    => ['index', 'edit', 'update', 'view'],
            'enfermeiras'=> ['index', 'view'],
            'anexos'     => ['index', 'pessoa', 'solicitacao', 'solicitacao_avulsa', 'solicitacao_avulsa_store', 'salvar', 'salvar_rascunho'],
            'pdf'        => ['viagem', 'protocolo', 'solicitacao_diaria'],
            'api'        => '*',
        ],
        'gabinete' => [
            'dashboard'  => ['index'],
            'veiculos'   => ['index', 'view'],
            'motoristas' => ['index', 'view'],
            'servidores_publicos' => ['index', 'view'],
            'viagens'    => ['index', 'view'],
            'enfermeiras'=> ['index', 'view'],
            'pdf'        => ['viagem', 'protocolo'],
            'api'        => '*',
        ],
        'sec_monitoramento' => [
            'dashboard'  => ['index'],
            'veiculos'   => ['index', 'view'],
            'motoristas' => ['index', 'view'],
            'servidores_publicos' => ['index', 'view'],
            'viagens'    => ['index', 'view'],
            'enfermeiras'=> ['index', 'view'],
            'pdf'        => ['viagem', 'protocolo'],
            'api'        => '*',
        ],
    ];

    public static function canAccess($controller, $action) {
        $perfil = Auth::perfil();
        
        if (!$perfil || !isset(self::$permissions[$perfil])) {
            return false;
        }

        $perms = self::$permissions[$perfil];

        if (!isset($perms[$controller])) {
            if (self::canManageByLoginException($controller, $action)) {
                return true;
            }
            return false;
        }

        if ($perms[$controller] === '*') {
            return true;
        }

        if (in_array($action, $perms[$controller], true)) {
            return true;
        }

        return self::canManageByLoginException($controller, $action);
    }

    public static function canDelete() {
        return Auth::isAdmin();
    }

    public static function canManageByLoginException($controller, $action = null) {
        if (!self::isCadastroExceptionLogin()) {
            return false;
        }

        $actionsPermitidas = [
            'servidores_publicos' => ['create', 'store', 'edit', 'update'],
            'enfermeiras' => ['create', 'store', 'edit', 'update'],
        ];

        if (!isset($actionsPermitidas[$controller])) {
            return false;
        }

        if ($action === null) {
            return true;
        }

        return in_array($action, $actionsPermitidas[$controller], true);
    }

    private static function isCadastroExceptionLogin() {
        $user = Auth::user();
        $login = strtolower(trim((string) ($user['login'] ?? '')));
        return in_array($login, self::LOGINS_CADASTRO_EXCECAO, true);
    }

    /**
     * Verifica se o perfil pode criar/editar viagens
     */
    public static function canEditViagem() {
        $perfil = Auth::perfil();
        return in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia', 'sec_diaria']);
    }

    /**
     * Verifica se o perfil pode preencher diária
     */
    public static function canEditDiaria() {
        $perfil = Auth::perfil();
        return in_array($perfil, ['admin', 'sec_diaria']);
    }

    /**
     * Retorna itens do menu lateral conforme o perfil
     */
    public static function menuItems() {
        $perfil = Auth::perfil();
        $items = [];

        $items[] = ['icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard', 'url' => 'dashboard'];

        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia', 'sec_diaria', 'gabinete', 'sec_monitoramento'])) {
            $items[] = ['icon' => 'fas fa-route', 'label' => 'Viagens', 'url' => 'viagens'];
        }

        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia', 'sec_diaria', 'gabinete', 'sec_monitoramento'])) {
            $items[] = ['icon' => 'fas fa-car', 'label' => 'Veículos', 'url' => 'veiculos'];
        }

        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_ambulancia', 'sec_diaria', 'gabinete', 'sec_monitoramento'])) {
            $items[] = ['icon' => 'fas fa-id-card', 'label' => 'Motoristas', 'url' => 'motoristas'];
        }

        // Secretaria de ambulância não usa o cadastro de servidores públicos no fluxo operacional.
        if (in_array($perfil, ['admin', 'sec_agendamento', 'sec_diaria', 'gabinete', 'sec_monitoramento'])) {
            $items[] = ['icon' => 'fas fa-id-badge', 'label' => 'Servidores Públicos', 'url' => 'servidores_publicos'];
        }

        if (in_array($perfil, ['admin', 'sec_ambulancia', 'sec_diaria', 'gabinete', 'sec_monitoramento'])) {
            $items[] = ['icon' => 'fas fa-user-nurse', 'label' => 'Enfermeiras', 'url' => 'enfermeiras'];
        }

        if (in_array($perfil, ['admin', 'sec_diaria'])) {
            $items[] = ['icon' => 'fas fa-paperclip', 'label' => 'Anexos', 'url' => 'anexos'];
        }

        if ($perfil === 'admin') {
            $items[] = ['icon' => 'fas fa-users', 'label' => 'Usuários', 'url' => 'usuarios'];
            $items[] = ['icon' => 'fas fa-clipboard-list', 'label' => 'Logs do Sistema', 'url' => 'logs'];
        }

        return $items;
    }
}

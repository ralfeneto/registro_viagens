<?php

/**
 * Configurações de envio de e-mail.
 *
 * Ajuste estes valores conforme o servidor de e-mail da prefeitura.
 * Se não configurar SMTP, o sistema tentará usar a função mail() do PHP.
 */

// Remetente padrão
define('MAIL_FROM_ADDRESS', 'nao-responder@seu-dominio.gov.br');
define('MAIL_FROM_NAME', 'Sistema de Controle de Viagens');

// Configurações SMTP (opcional). Se não utilizar SMTP dedicado, deixe em branco.
define('MAIL_SMTP_HOST', '');
define('MAIL_SMTP_PORT', 587);
define('MAIL_SMTP_USER', '');
define('MAIL_SMTP_PASS', '');


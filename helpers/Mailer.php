<?php

require_once __DIR__ . '/../config/mail.php';

/**
 * Helper simples para envio de e-mails.
 *
 * Neste projeto, usamos a função mail() do PHP por padrão.
 * Se desejar usar SMTP autenticado (PHPMailer, etc.), adapte este helper.
 */
class Mailer {

    public static function send($to, $subject, $body) {
        if (empty($to)) {
            return false;
        }

        $from = MAIL_FROM_ADDRESS;
        $fromName = MAIL_FROM_NAME;

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        $headers = [];
        $headers[] = 'From: ' . sprintf('"%s" <%s>', self::escapeHeader($fromName), $from);
        $headers[] = 'Reply-To: ' . $from;
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';

        $headersStr = implode("\r\n", $headers);

        // mail() retorna boolean; suprimimos warnings para não quebrar fluxo
        return @mail($to, $encodedSubject, $body, $headersStr);
    }

    private static function escapeHeader($str) {
        return str_replace(['"', "\r", "\n"], ['\"', '', ''], $str);
    }
}


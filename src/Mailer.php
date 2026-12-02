<?php

declare(strict_types=1);

namespace App;

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

final class Mailer
{
    /**
     * Envía un email por SMTP con la configuración de .env.
     *
     * @throws RuntimeException si falta configuración o el envío falla.
     */
    public static function send(string $to, string $subject, string $html, string $text): void
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = self::env('SMTP_HOST');
            $mail->Port = (int) self::env('SMTP_PORT');
            $mail->SMTPAuth = true;
            $mail->Username = self::env('SMTP_USER');
            $mail->Password = self::env('SMTP_PASS');
            $mail->SMTPSecure = self::env('SMTP_SECURE') === 'ssl'
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;

            $mail->setFrom(self::env('MAIL_FROM'), $_ENV['MAIL_FROM_NAME'] ?? '');
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text;

            $mail->send();
        } catch (MailerException $e) {
            throw new RuntimeException('Error al enviar el email: ' . $e->getMessage(), 0, $e);
        }
    }

    private static function env(string $key): string
    {
        if (!isset($_ENV[$key]) || $_ENV[$key] === '') {
            throw new RuntimeException("Falta la variable de entorno {$key} en .env");
        }

        return $_ENV[$key];
    }
}

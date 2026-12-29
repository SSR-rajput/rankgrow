<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Sends mail via PHP mail() when MAIL_ENABLED=true.
 * When disabled (local dev default), the message is written to
 * storage/logs/mail.log so password-reset links can be tested locally.
 * It never pretends an email was delivered when it was not sent.
 */
final class MailService
{
    public static function send(string $to, string $subject, string $body): bool
    {
        if (!config('mail.enabled')) {
            $log = BASE_PATH . '/storage/logs/mail.log';
            $entry = sprintf(
                "[%s] MAIL_ENABLED=false — not sent. To: %s | Subject: %s\n%s\n%s\n",
                date('Y-m-d H:i:s'), $to, $subject, $body, str_repeat('-', 60)
            );
            @file_put_contents($log, $entry, FILE_APPEND);
            return false;
        }

        $headers = [
            'From: ' . config('mail.from_name') . ' <' . config('mail.from') . '>',
            'Reply-To: ' . config('mail.from'),
            'Content-Type: text/plain; charset=UTF-8',
            'X-Mailer: RankGrow',
        ];
        return mail($to, $subject, $body, implode("\r\n", $headers));
    }
}

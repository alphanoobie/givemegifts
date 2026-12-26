<?php
namespace App;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;

final class Mailer
{
    private function make(bool $keepAlive, int $timeout): PHPMailer
    {
        $mail = new PHPMailer(true);                   // true = throw exceptions
        $mail->isSMTP();
        $mail->Host          = (string) Config::get('mail.host', 'localhost');
        $mail->Port          = (int) Config::get('mail.port', 1025);
        $mail->SMTPAuth      = false;                  // Mailpit has no login or TLS
        $mail->SMTPAutoTLS   = false;
        $mail->SMTPKeepAlive = $keepAlive;
        $mail->Timeout       = $timeout;
        $mail->CharSet       = 'UTF-8';
        $mail->setFrom(
            (string) Config::get('mail.from', 'no-reply@givemegifts.test'),
            (string) Config::get('mail.from_name', 'Give Me Gifts')
        );
        return $mail;
    }

    // Anything that can reach an email header must never contain a line break
    private static function oneLine(string $s): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $s));
    }

    // One email per recipient. Returns ['sent' => [...], 'failed' => [...]].
    public function invites(array $emails, string $weddingTitle, string $link): array
    {
        $sent   = [];
        $failed = [];
        $streak = 0;                                   // consecutive failures

        $mail        = $this->make(true, 10);          // one connection for the whole send
        $headerTitle = self::oneLine($weddingTitle);
        $htmlTitle   = e($weddingTitle);
        $htmlLink    = e($link);

        foreach ($emails as $email) {
            if ($streak >= 3) {                        // the server is probably down: stop waiting
                $failed[] = $email;
                continue;
            }

            try {
                $mail->clearAddresses();
                $mail->addAddress($email);
                $mail->Subject = 'Gift wishlist invitation: ' . $headerTitle;
                $mail->isHTML(true);
                $mail->Body    = "<p>You have been invited to view the gift wishlist for <strong>{$htmlTitle}</strong>.</p>"
                               . "<p><a href=\"{$htmlLink}\">Open the wishlist</a></p>"
                               . "<p>If the link does not work, copy this address into your browser:<br>{$htmlLink}</p>"
                               . '<p>If you were not expecting this message, you can ignore it.</p>';
                $mail->AltBody = "You have been invited to view the gift wishlist for {$weddingTitle}.\n\n"
                               . "Open the wishlist: {$link}\n\n"
                               . "If you were not expecting this message, you can ignore it.";
                $mail->send();

                $sent[] = $email;
                $streak = 0;
            } catch (MailException $e) {
                error_log('Invite email failed: ' . $e->getMessage());
                $failed[] = $email;
                $streak++;
            }
        }

        $mail->smtpClose();
        return ['sent' => $sent, 'failed' => $failed];
    }

    // $d = GuestName, GuestEmail, AmountCents, ItemTitle, WeddingTitle. Throws on any failure.
    public function thankYou(array $d): void
    {
        $mail = $this->make(false, 5);                 // short timeout: Stripe is waiting for our 200

        $guest   = self::oneLine($d['GuestName']);
        $first   = explode(' ', $guest)[0] ?: 'there';
        $item    = self::oneLine($d['ItemTitle']);
        $wedding = self::oneLine($d['WeddingTitle']);

        $amount = formatMoney((int) $d['AmountCents']);
        if ($amount === '' || $amount[0] !== '$') {    // add the symbol if your formatMoney leaves it off
            $amount = '$' . $amount;
        }

        $mail->addAddress($d['GuestEmail'], $guest);
        $mail->Subject = 'Thank you for your gift to ' . $wedding;
        $mail->isHTML(true);
        $mail->Body    = '<p>Hi ' . e($first) . ',</p>'
                       . '<p>Thank you for contributing <strong>' . e($amount) . '</strong> towards <strong>'
                       . e($item) . '</strong> for ' . e($wedding) . '. Your payment has been received.</p>'
                       . '<p>With thanks,<br>' . e($wedding) . '</p>';
        $mail->AltBody = "Hi {$first},\n\n"
                       . "Thank you for contributing {$amount} towards {$item} for {$wedding}. "
                       . "Your payment has been received.\n\nWith thanks,\n{$wedding}\n";

        $mail->send();
        $mail->smtpClose();
    }
}
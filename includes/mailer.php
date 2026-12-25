<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

function makeMailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = env('MAIL_HOST', 'localhost');
    $mail->Port = (int) env('MAIL_PORT', 1025);
    $mail->SMTPAuth = false;
    $mail->SMTPAutoTLS = false;
    $mail->SMTPKeepAlive = false;
    $mail->Timeout = 10;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom(
        env('MAIL_FROM', 'no-reply@givemegifts.test'),
        env('MAIL_FROM_NAME', 'Give Me Gifts')
    );
    return $mail;
}

function sendInviteEmails(array $emails, string $weddingTitle, string $link): array
{
    $sent = [];
    $failed = [];
    $streak = 0;

    $mail = makeMailer();

    $headerTitle = trim(preg_replace('/[\r\n]+/', ' ', $weddingTitle));
    $htmlTitle = e($weddingTitle);
    $htmlLink = e($link);

    foreach ($emails as $email) {
        if ($streak >= 3) {
            $failed = $email;
            continue;
        }

        try {
            $mail->clearAddresses();
            $mail->addAddress($email);
            $mail->Subject = 'Gift wishlist invitation: ' . $headerTitle;
            $mail->isHTML(true);
            $mail->Body = "<p>You have been invited to view the gift wishlist for <strong>{$htmlTitle}</strong>.</p>"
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
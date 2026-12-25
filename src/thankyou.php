<?php

require_once __DIR__.'/../includes/helpers.php';

function claimThankYou(PDO $pdo, int $contributionId): bool
{
    $stmt = $pdo->prepare(
        'Update Contributions SET ThankYouSentAt = NOW()
        WHERE ContributionID = :id AND Status = :paid AND ThankYouSentAt IS NULL'
    );
    $stmt->execute(['id' => $contributionId, 'paid' => 'paid']);
    return $stmt->rowCount() === 1;

}

function releaseThankYou(PDO $pdo, int $contributionId): void
{
    $stmt = $pdo->prepare('UPDATE Contributions SET ThankYouSentAt = NULL WHERE ContributionID = :id');
    $stmt->execute(['id' => $contributionId]);
}

function getThankYouDetails(PDO $pdo, int $contributionId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT c.GuestName, c.GuestEmail, c.AmountCents,
                i.Title AS ItemTitle, w.Title AS WeddingTitle
         FROM Contributions c
         JOIN WishlistItems i ON i.ItemID = c.ItemID
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         WHERE c.ContributionID = :id'
    );
    $stmt->execute(['id' => $contributionId]);
    $row = $stmt->fetch();

    return $row === false ? null : $row;
}

function sendThankYouEmail(array $d): void
{
    $mail = makeMailer();                              // from includes/mailer.php
    $mail->SMTPKeepAlive = false;
    $mail->Timeout       = 5;                          // Stripe is waiting for our answer

    // No line breaks in anything that can reach a header
    $clean   = static fn(string $s): string => trim(preg_replace('/[\r\n]+/', ' ', $s));
    $guest   = $clean($d['GuestName']);
    $first   = explode(' ', $guest)[0] ?: 'there';
    $item    = $clean($d['ItemTitle']);
    $wedding = $clean($d['WeddingTitle']);

    $amount = formatMoney((int) $d['AmountCents']);
    if ($amount === '' || $amount[0] !== '$') {        // add the symbol if your formatMoney leaves it off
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

// Never throws and never includes an email address in what it returns
function thankYouOutcome(PDO $pdo, int $contributionId): string
{
    $claimed = false;

    try {
        $claimed = claimThankYou($pdo, $contributionId);
        if (!$claimed) {
            return 'skipped: not paid, or already sent';
        }

        $details = getThankYouDetails($pdo, $contributionId);
        if ($details === null) {
            throw new RuntimeException('contribution details not found');
        }

        sendThankYouEmail($details);
        return 'sent';
    } catch (Throwable $e) {                           // Throwable also catches errors, not just exceptions
        error_log("Thank-you for contribution {$contributionId} failed: " . $e->getMessage());

        if ($claimed) {
            try {
                releaseThankYou($pdo, $contributionId);
            } catch (Throwable $e2) {
                error_log('Could not release thank-you claim: ' . $e2->getMessage());
            }
        }
        return 'failed: ' . get_class($e);
    }
}
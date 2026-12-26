<?php
use App\Config;

require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/invites.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../src/weddings.php';
require_once __DIR__ . '/../src/invites.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
verifyCsrf();
set_time_limit(60);

$maxPerSend = (int) Config::get('limits.max_invites_per_send');
$maxPerDay  = (int) Config::get('limits.max_invites_per_day');

$userId = currentUserId();
$raw    = is_string($_POST['emails'] ?? null) ? $_POST['emails'] : '';

function backWithErrors(array $errors, string $raw): never
{
    $_SESSION['invite_flash'] = ['errors' => $errors, 'old' => ['emails' => $raw]];
    header('Location: wishlist.php#invite');
    exit;
}

try {
    $wedding = getWeddingForUser($pdo, $userId);       // the wedding comes from the session, never the request
    if ($wedding === null) {
        header('Location: create-wishlist.php');
        exit;
    }

    if (strlen($raw) > 10000) {
        backWithErrors(['That is too much text. Please send fewer addresses at once.'], '');
    }

    $parsed = parse_invite_emails($raw);
    $errors = [];

    if (!$parsed['valid'] && !$parsed['invalid']) {
        $errors[] = 'Enter at least one email address.';
    }
    if ($parsed['invalid']) {
        $shown    = array_map(fn($s) => mb_substr($s, 0, 60), array_slice($parsed['invalid'], 0, 10));
        $errors[] = 'These do not look like email addresses: ' . implode(', ', $shown)
            . (count($parsed['invalid']) > 10 ? ' and more' : '') . '. Nothing was sent.';
    }
    if (count($parsed['valid']) > $maxPerSend) {
        $errors[] = 'You entered ' . count($parsed['valid']) . ' addresses. The limit is '
            . $maxPerSend . ' per send. Nothing was sent.';
    }

    $remaining = $maxPerDay - invitesSentTodayForUser($pdo, $userId);
    if (!$errors && count($parsed['valid']) > max(0, $remaining)) {
        $errors[] = 'You can send ' . max(0, $remaining) . ' more invitations today. Nothing was sent.';
    }

    if ($errors) {
        backWithErrors($errors, $raw);
    }

    $link   = guestUrl($wedding['InviteToken']);
    $result = sendInviteEmails($parsed['valid'], $wedding['Title'], $link);

    foreach ($result['sent'] as $email) {
        try {
            logInviteForUser($pdo, $userId, $email);
        } catch (PDOException $e) {
            error_log('Invite log failed: ' . $e->getMessage());   // the email already went out
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
} catch (\PHPMailer\PHPMailer\Exception $e) {
    error_log('Mailer setup failed: ' . $e->getMessage());
    backWithErrors(['We could not send email right now. Please try again later.'], $raw);
}

$message = 'Sent ' . count($result['sent']) . ' invitation(s).';
if ($result['failed']) {
    $message .= ' ' . count($result['failed']) . ' could not be sent: '
        . implode(', ', array_slice($result['failed'], 0, 10)) . '.';
}
$_SESSION['flash_message'] = $message;

header('Location: wishlist.php#invite');
exit;
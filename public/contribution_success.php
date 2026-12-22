<?php
require_once __DIR__ . '/../includes/bootsrap.php';

// The token is in the URL, so keep it out of Referer headers and search indexes
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

// The token is used ONLY to build a link back. It proves nothing about any payment.
$token   = $_GET['t'] ?? '';
$backUrl = (is_string($token) && preg_match('/^[0-9a-f]{32}$/D', $token))
    ? 'guest.php?t=' . $token
    : 'index.php';

$pageTitle = 'Thank you';
require __DIR__ . '/../includes/header.php';
?>

<h1>Thank you!</h1>
<p>We're confirming your payment. This usually takes a few seconds, and your contribution
   will appear on the wishlist once it's confirmed.</p>
<p>If it hasn't appeared after a few minutes, please check back later.</p>
<p><a href="<?= e($backUrl) ?>">Back to the wishlist</a></p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
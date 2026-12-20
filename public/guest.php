<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/guest_view.php';

// The token is a secret in the URL: keep it out of Referer headers and search engines
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

function guestNotFound(): void
{
    http_response_code(404);
    $pageTitle = 'Wishlist not found';
    require __DIR__ . '/../includes/header.php';
    echo '<h1>Wishlist not found</h1><p>Please check the link you were given.</p>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// 1. Format check before any database work
$token = $_GET['t'] ?? '';
if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token)) {
    guestNotFound();
}

// 2. Look up the wedding, then fetch everything else with its ID
try {
    $wedding = getWeddingByToken($pdo, $token);

    if ($wedding !== null) {
        $weddingId    = (int) $wedding['WeddingID'];
        $items        = listGuestItems($pdo, $weddingId);
        $totals       = getGuestTotals($pdo, $weddingId);
        $contributors = listGuestContributors($pdo, $weddingId);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if ($wedding === null) {
    guestNotFound();
}

$totalPercent = fundedPercent($totals['raised'], $totals['goal']);

$pageTitle = $wedding['Title'];
require __DIR__ . '/../includes/header.php';
?>

<h1><?= e($wedding['Title']) ?></h1>
<p><?= e(date('j F Y', strtotime($wedding['WeddingDate']))) ?></p>

<h2>Wishlist</h2>
<?php if (!$items): ?>
  <p>No items yet. Check back soon.</p>
<?php else: ?>
  <ul>
    <?php foreach ($items as $item): ?>
      <?php
        $raised   = (int) $item['RaisedCents'];
        $goal     = (int) $item['GoalCents'];
        $percent  = fundedPercent($raised, $goal);
        $barValue = min(100, $percent);
        $names    = $contributors[(int) $item['ItemID']] ?? [];
      ?>
      <li>
        <strong><?= e($item['Title']) ?></strong>
        <?php if (!empty($item['Description'])): ?>
          <br><?= e($item['Description']) ?>
        <?php endif; ?>
        <br>
        <progress max="100" value="<?= $barValue ?>"
                  aria-label="Funding progress for <?= e($item['Title']) ?>"><?= $percent ?>%</progress>
        <span><?= e(formatMoney($raised)) ?> of <?= e(formatMoney($goal)) ?> (<?= $percent ?>%)</span>
        <?php if ($names): ?>
          <br><small>Contributed by <?= e(implode(', ', array_column($names, 'FirstName'))) ?></small>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2>Total</h2>
<progress max="100" value="<?= min(100, $totalPercent) ?>"><?= $totalPercent ?>%</progress>
<p>
  <strong><?= e(formatMoney($totals['raised'])) ?></strong>
  raised of <?= e(formatMoney($totals['goal'])) ?> (<?= $totalPercent ?>%)
</p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
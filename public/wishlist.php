<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/weddings.php';
require_once __DIR__ . '/../src/wishlist_items.php';
requireLogin();
$userId = currentUserId();

try {
  $wedding = getWeddingForUser($pdo, $userId);
  if ($wedding === null) {
    header('Location: create-wishlist.php');
    exit;
  }
  $items = listItemsForUser($pdo, $userId);
  $totals = getTotalsForUser($pdo, $userId);
  $contributorsByItem = listContributorsForUser($pdo, $userId);
} catch (PDOException $e) {
  error_log($e->getMessage());
  http_response_code(500);
  exit('Something went wrong. Please try again.');
}

// One-time messages
$message = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message']);
$flash = $_SESSION['item_flash'] ?? [];
unset($_SESSION['item_flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];
// invite errors
$inviteFlash = $_SESSION['invite_flash'] ?? [];
unset($_SESSION['invite_flash']);
$inviteErrors = $inviteFlash['errors'] ?? [];
$inviteOld = $inviteFlash['old'] ?? [];

$totalPercent = fundedPercent($totals['raised'], $totals['goal']);

$pageTitle = $wedding['Title'];
require __DIR__ . '/../includes/header.php';
?>

<h1><?= e($wedding['Title']) ?></h1>
<p>Wedding date: <?= e($wedding['WeddingDate']) ?></p>

<h2>Share with guests</h2>
<p>Send this link to your guests. Anyone who has it can view your wishlist.</p>

<input type="text" id="guest-link" size="50" readonly value="<?= e(guestUrl($wedding['InviteToken'])) ?>">
<button type="button" id="copy-link">Copy link</button>
<span id="copy-status" aria-live="polite"></span>

<script>
  document.getElementById('copy-link').addEventListener('click', function () {
    var input = document.getElementById('guest-link');
    var status = document.getElementById('copy-status');
    navigator.clipboard.writeText(input.value).then(function () {
      status.textContent = ' Copied!';
    }).catch(function () {
      input.select();
      status.textContent = ' Press Ctrl+C to copy.';
    });
  });
</script>

<h2 id="invite">Email invitations</h2>

<?php if ($inviteErrors): ?>
  <ul class="errors">
    <?php foreach ($inviteErrors as $error): ?>
      <li>
        <?= e($error) ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="send_invites.php" method="post">
  <?= csrfField() ?>
  <label for="emails">Guest email addresses (separate with commas, spaces or new lines; up to 50 at a time)</label>
  <textarea id="emails" name="emails" rows="4" maxlength="10000"
    required><?= e($inviteOld['emails'] ?? '') ?></textarea>
  <button type="submit">Send invitations</button>
</form>

<?php if ($message): ?>
  <p class="notice"><?= e($message) ?></p>
<?php endif; ?>

<h2>Items</h2>
<?php if (!$items): ?>
  <p>No items yet. Add one below.</p>
<?php else: ?>
  <ul>
    <?php foreach ($items as $item): ?>
      <?php
      $raised = (int) $item['RaisedCents'];
      $goal = (int) $item['GoalCents'];
      $paidBy = (int) $item['ContributorCount'];
      $percent = fundedPercent($raised, $goal);
      $barValue = min(100, $percent);
      $guests = $contributorsByItem[(int) $item['ItemID']] ?? [];
      ?>
      <li>
        <!-- image -->
        <?php $img = imageUrl($item['ImagePath'] ?? null); ?>
        <?php if ($img): ?>
          <img class="item-image" src="<?= e($img) ?>" alt="Photo of <?= e($item['Title']) ?>" loading="lazy">
        <?php endif; ?>
        <!-- --------------- -->
        <strong><?= e($item['Title']) ?></strong>
        <?php if (!empty($item['Description'])): ?>
          <br><?= e($item['Description']) ?>
        <?php endif; ?>
        <br>
        <progress max="100" value="<?= $barValue ?>"
          aria-label="Funding progress for <?= e($item['Title']) ?>"><?= $percent ?>%</progress>
        <span>
          <?= e(formatMoney($raised)) ?> of <?= e(formatMoney($goal)) ?> (<?= $percent ?>%)
          &middot; <?= $paidBy ?>     <?= $paidBy === 1 ? 'contributor' : 'contributors' ?>
        </span>

        <?php if ($guests): ?>
          <ul class="contributors">
            <?php foreach ($guests as $g): ?>
              <li>
                <strong><?= e($g['GuestName']) ?></strong>
                <small><?= e(date('j M Y', strtotime($g['CreatedAt']))) ?></small>
                <?php if ($g['Message'] !== null && $g['Message'] !== ''): ?>
                  <br><?= e($g['Message']) ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <a href="edit_item.php?id=<?= (int) $item['ItemID'] ?>">Edit</a>

        <?php if ((int) $item['ContributionCount'] === 0): ?>
          <form action="delete_item.php" method="post" style="display:inline"
            onsubmit="return confirm('Delete this item permanently?');">
            <?= csrfField() ?>
            <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
            <button type="submit">Delete</button>
          </form>
        <?php else: ?>
          <form action="archive_item.php" method="post" style="display:inline"
            onsubmit="return confirm('Archive this item? It will be hidden from the list.');">
            <?= csrfField() ?>
            <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
            <button type="submit">Archive</button>
          </form>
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

<h2>Add an item</h2>
<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="add_item.php" method="post" enctype="multipart/form-data">
  <?= csrfField() ?>

  <label for="item_name">Item name</label>
  <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($old['item_name'] ?? '') ?>">

  <label for="item_description">Description</label>
  <textarea id="item_description" name="item_description" rows="3"
    maxlength="1000"><?= e($old['item_description'] ?? '') ?></textarea>

  <label for="goal_amount">Goal amount (AUD)</label>
  <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
    value="<?= e($old['goal_amount'] ?? '') ?>">

  <label for="image">Image (optional; JPEG, PNG or WebP, max 3 MB)</label>
  <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">

  <button type="submit">Add item</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
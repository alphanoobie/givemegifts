<?php
$flash = $_SESSION['item_flash'] ?? [];
unset($_SESSION['item_flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

// Extract wedding id from request
$weddingID = filter_var(
  $_GET['wedding'] ?? null,
  FILTER_VALIDATE_INT,
  ['options' => ['min_range' => 1]]
);

$wedding = false;
$items = [];

try {
  // Get wedding from database
  if ($weddingID) {
    $stmt = $pdo->prepare('SELECT WeddingID, Title, WeddingDate FROM Weddings WHERE WeddingID = :weddingID');
    $stmt->execute([$weddingID]);
    $wedding = $stmt->fetch();

    // fetch items from database
    $stmt = $pdo->prepare(
      "SELECT i.ItemID, i.Title, i.Description, i.GoalCents,
            COALESCE(SUM(CASE WHEN c.Status = 'paid' THEN c.AmountCents END), 0) AS RaisedCents,
            COUNT(CASE WHEN c.Status = 'paid' THEN c.ContributionID END) AS ContributorCount,
            COUNT(c.ContributionID) AS ContributionCount
     FROM WishlistItems i
     LEFT JOIN Contributions c ON c.ItemID = i.ItemID
     WHERE i.WeddingID = :wedding AND i.ArchivedAt IS NULL
     GROUP BY i.ItemID
     ORDER BY i.SortOrder, i.ItemID"
    );
    $stmt->execute(['wedding' => $weddingID]);
    $items = $stmt->fetchAll();
  }



  // TOTAL GOAL AND RAISED AMOUNT
  $stmt = $pdo->prepare(
    "SELECT
       (SELECT COALESCE(SUM(GoalCents), 0)
        FROM WishlistItems
        WHERE WeddingID = :wedding_goal AND ArchivedAt IS NULL) AS TotalGoalCents,
       (SELECT COALESCE(SUM(c.AmountCents), 0)
        FROM Contributions c
        JOIN WishlistItems i ON i.ItemID = c.ItemID
        WHERE i.WeddingID = :wedding_raised AND c.Status = 'paid') AS TotalRaisedCents"
  );
  $stmt->execute([
    'wedding_goal' => $weddingID,
    'wedding_raised' => $weddingID,
  ]);
  $totals = $stmt->fetch();

  $totalGoal = (int) $totals['TotalGoalCents'];
  $totalRaised = (int) $totals['TotalRaisedCents'];
  $totalPercent = fundedPercent($totalRaised, $totalGoal);


  // CONTRIBUTOR LIST
  $stmt = $pdo->prepare(
    "SELECT c.ItemID, c.GuestName, c.Message, c.CreatedAt
     FROM Contributions c
     JOIN WishlistItems i ON i.ItemID = c.ItemID
     WHERE i.WeddingID = :wedding
       AND i.ArchivedAt IS NULL
       AND c.Status = 'paid'
     ORDER BY c.CreatedAt DESC, c.ContributionID DESC"
  );
  $stmt->execute(['wedding' => $weddingID]);

  // Bucket the rows by item: [ItemID => [row, row, ...]]
  $contributorsByItem = [];
  foreach ($stmt->fetchAll() as $row) {
    $contributorsByItem[(int) $row['ItemID']][] = $row;
  }
} catch (PDOException $e) {
  print_r($e);
  error_log($e->getMessage());
  http_response_code(500);
  exit('Something went wrong');
}

if ($wedding === false) {
  http_response_code(404);
  $pageTitle = 'Wishlist not found';
  require __DIR__ . '/../includes/header.php';
  echo '<h1>Wishlist not found</h1>';
  require __DIR__ . '/../includes/footer.php';
  exit;
}


$pageTitle = $wedding['Title'];

require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($wedding['Title']) ?></h1>
<?php if ($flash): ?>
  <p class="notice"><?= e($flash) ?></p>
<?php endif; ?>
<p>Wedding date: <?= e($wedding['WeddingDate']) ?></p>

<h2>Items</h2>
<?php if (!$items): ?>
  <p>No items yet.</p>
<?php else: ?>
  <ul>
    <?php foreach ($items as $item): ?>
      <?php
      $raised = (int) $item['RaisedCents'];
      $goal = (int) $item['GoalCents'];
      $paidBy = (int) $item['ContributorCount'];
      $percent = fundedPercent($raised, $goal);
      $barValue = min(100, $percent);
      ?>
      <li>
        <strong><?= e($item['Title']) ?></strong>
        <progress max="100" value="<?= $barValue ?>"
          aria-label="Funding progress for <?= e($item['Title']) ?>"><?= $percent ?>%</progress>
        <span>
          <?= e(formatMoney($raised)) ?> of <?= e(formatMoney($goal)) ?> (<?= $percent ?>%)
          &middot;
        </span> (<?= $paidBy ?>     <?= $paidBy === 1 ? 'contributor' : 'contributors' ?>)
        <?php if (!empty($item['Description'])): ?>
          <br><?= e($item['Description']) ?>
        <?php endif; ?>
        <a href="edit_item.php?wedding=<?= (int) $weddingID ?>&amp;id=<?= (int) $item['ItemID'] ?>">Edit</a>
        <?php if ((int) $item['ContributionCount'] === 0): ?>
          <form action="delete_item.php" method="post" style="display:inline"
            onsubmit="return confirm('Delete this item permanently?');">
            <input type="hidden" name="wedding" value="<?= (int) $weddingId ?>">
            <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
            <button type="submit">Delete</button>
          </form>
        <?php else: ?>
          <form action="archive_item.php" method="post" style="display:inline"
            onsubmit="return confirm('Archive this item? It will be hidden from the list.');">
            <input type="hidden" name="wedding" value="<?= (int) $weddingId ?>">
            <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
            <button type="submit">Archive</button>
          </form>
        <?php endif; ?>
        <!-- Contributor List -->
        <?php $guests = $contributorsByItem[(int) $item['ItemID']] ?? []; ?>

        <?php if ($guests): ?>
          <ul class="contributors">
            <?php foreach ($guests as $g): ?>
              <li>
                <strong>
                  <?= e($g['GuestName']) ?>
                </strong>
                <small>
                  <?= e(date('j M Y', strtotime($g['CreatedAt']))) ?>
                </small>
                <?php if ($g['Message'] !== null && $g['Message'] !== ''): ?>
                  <br>
                  <?= e($g['Message']) ?>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <!-- Contributor List -->
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>


<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2>Total</h2>
<progress max="100" value="<?= min(100, $totalPercent) ?>">
  <?= $totalPercent ?>%
</progress>
<p>
  <strong>
    <?= e(formatMoney($totalRaised)) ?>
  </strong>
  raised of
  <?= e(formatMoney($totalGoal)) ?> (
  <?= $totalPercent ?>%)
</p>

<h2>Add an item</h2>
<form action="add_item.php" method="post">
  <input type="hidden" name="wedding" value="<?= (int) $weddingId ?>">

  <label for="item_name">Item name</label>
  <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($old['item_name'] ?? '') ?>">

  <label for="item_description">Description</label>
  <textarea id="item_description" name="item_description" rows="3"
    maxlength="1000"><?= e($old['item_description'] ?? '') ?></textarea>

  <label for="goal_amount">Goal amount (AUD)</label>
  <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
    value="<?= e($old['goal_amount'] ?? '') ?>">

  <button type="submit">Add item</button>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
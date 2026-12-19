<?php
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/items.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

function notFound(): void
{
    http_response_code(404);
    $pageTitle = 'Item not found';
    require __DIR__ . '/../includes/header.php';
    echo '<h1>Item not found</h1>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// 1. Validate the IDs from the URL (used by both GET and POST)
$intOptions = ['options' => ['min_range' => 1]];
$weddingId  = filter_var($_GET['wedding'] ?? null, FILTER_VALIDATE_INT, $intOptions);
$itemId     = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, $intOptions);

if ($weddingId === false || $itemId === false) {
    notFound();
}

// 2. Fetch the item, scoped to its wedding and not archived
try {
    $stmt = $pdo->prepare(
        'SELECT ItemID, Title, Description, GoalCents
         FROM WishlistItems
         WHERE ItemID = :item AND WeddingID = :wedding AND ArchivedAt IS NULL'
    );
    $stmt->execute(['item' => $itemId, 'wedding' => $weddingId]);
    $item = $stmt->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if ($item === false) {
    notFound();
}

// 3. Starting form values come from the database
$errors = [];
$form = [
    'item_name'        => $item['Title'],
    'item_description' => $item['Description'] ?? '',
    'goal_amount'      => centsToInput((int) $item['GoalCents']),
];

// 4. POST: validate, then save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = validate_item($_POST);

    if ($result['errors']) {
        $errors = $result['errors'];
        $form   = $result['old'];       // keep what the user typed
    } else {
        try {
            $stmt = $pdo->prepare(
                'UPDATE WishlistItems
                 SET Title = :title, Description = :description, GoalCents = :goal
                 WHERE ItemID = :item AND WeddingID = :wedding AND ArchivedAt IS NULL'
            );
            $stmt->execute([
                'title'       => $result['item']['name'],
                'description' => $result['item']['description'] === '' ? null : $result['item']['description'],
                'goal'        => $result['item']['goal_cents'],
                'item'        => $itemId,
                'wedding'     => $weddingId,
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Something went wrong. Please try again.');
        }

        header('Location: wishlist.php?wedding=' . $weddingId);
        exit;
    }
}

// 5. Render the form (GET, or POST with errors)
$pageTitle = 'Edit ' . $item['Title'];
require __DIR__ . '/../includes/header.php';
?>

<h1>Edit item</h1>

<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="edit_item.php?wedding=<?= $weddingId ?>&amp;id=<?= $itemId ?>" method="post">
  <label for="item_name">Item name</label>
  <input type="text" id="item_name" name="item_name" maxlength="150"
         required value="<?= e($form['item_name']) ?>">

  <label for="item_description">Description</label>
  <textarea id="item_description" name="item_description" rows="3"
            maxlength="1000"><?= e($form['item_description']) ?></textarea>

  <label for="goal_amount">Goal amount (AUD)</label>
  <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01"
         required value="<?= e($form['goal_amount']) ?>">

  <button type="submit">Save changes</button>
  <a href="wishlist.php?wedding=<?= $weddingId ?>">Cancel</a>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
<?php
require __DIR__ . '/../includes/bootsrap.php';

#Check if wishlist exists or redirects to create
$wishlist = $_SESSION['wishlist'] ?? null;
if (!$wishlist) {
  header('Location: create-wishlist.php');
  exit;
}


#check if errors and store in respective variables
$flash = $_SESSION['item_flash'] ?? null;
unset($_SESSION['item_flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];

$pageTitle = $wishlist['couple_names'];

require __DIR__ . '/../includes/header.php';
?>

<pre><?= e(print_r($_SESSION, true)) ?></pre>

<h1><?= e($wishlist['couple_names']) ?></h1>
<p>Wedding date: <?= e($wishlist['wedding_date']) ?></p>

<p>
  <?= e(print_r($wishlist, true)) ?>
</p>

<h2>Items</h2>
<?php if (!$wishlist['items']): ?>
  <p>No items yet. Add one below.</p>
<?php else: ?>
  <ul>
    <?php foreach ($wishlist['items'] as $index => $item): ?>
      <li>
        <strong><?= e($item['name']) ?></strong>
        &ndash; goal $<?= number_format($item['goal_cents'] / 100, 2) ?>
        <?php if ($item['description'] !== ''): ?>
          <br><?= e($item['description']) ?>
        <?php endif; ?>

        <form action="delete_item.php" method="post" style="display:inline" onsubmit="return confirm('Delete this item?');">
          <input type="hidden" name="index" value="<?= (int) $index ?>">
          <button type="submit">Delete</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2>Add an item</h2>
<?php if ($errors): ?>
  <ul class="errors"></ul>
  <?php foreach ($errors as $error): ?>
    <li><? e($error); ?></li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="add_item.php" method="post">
  <label for="item_name">Item name</label>
  <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($old['item_name'] ?? '') ?>">

  <label for="item_description">Description</label>
  <textarea id="item_description" name="item_description" rows="3"
    maxlength="1000"><?= e($old['item_description'] ?? '') ?></textarea>

  <label for="goal_amount">Goal amount (AUD)</label>
  <input type="number" id="goal_amount" name="goal_amount" min="1" step="0.01" required
    value="<?= e($old['goal_amount'] ?? '') ?>">

  <button type="submit">Add item</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
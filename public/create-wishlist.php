<?php

require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/weddings.php';
require_once __DIR__ . '/../src/wishlist_items.php';
requireLogin();
$userId = currentUserId();

$wedding = getWeddingForUser($pdo, $userId);
if ($wedding !== null) {
    header('Location: wishlist.php?wedding=' . (int) $wedding['WeddingID']);
    exit;
}


$flash = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];


$pageTitle = "Create your wishlist";
require __DIR__ . "/../includes/header.php";
?>

<h1>Create your wishlist</h1>

<?php if ($errors): ?>
  <ul class="errors"></ul>
  <?php foreach ($errors as $error): ?>
    <li><?= e($error) ?></li>
  <?php endforeach; ?>
  </ul>
<?php endif; ?>


<form action="create.php" method="post">
  <fieldset>
    <legend>The couple</legend>

    <label for="couple_names">Couple names</label>
    <input type="text" id="couple_names" name="couple_names" maxlength="150" required placeholder="Sam &amp; Alex">

    <label for="wedding_date">Wedding date</label>
    <input type="date" id="wedding_date" name="wedding_date" required>
  </fieldset>

  <fieldset>
    <legend>First gift</legend>

    <label for="item_name">Item name</label>
    <input type="text" id="item_name" name="item_name" maxlength="150" required>

    <label for="item_description">Description</label>
    <textarea id="item_description" name="item_description" rows="4" maxlength="1000"></textarea>

    <label for="goal_amount">Goal amount (AUD)</label>
    <input type="number" id="goal_amount" name="goal_amount" min="1" step="0.01" required>
  </fieldset>

  <button type="submit">Create wishlist</button>
</form>


<?php require __DIR__ . "/../includes/footer.php";
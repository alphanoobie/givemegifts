<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/items.php';
require_once __DIR__ . '/../src/wishlist_items.php';
requireLogin();
$userId = currentUserId();

function notFound(): void
{
    http_response_code(404);
    $pageTitle = 'Item not found';
    require __DIR__ . '/../includes/header.php';
    echo '<h1>Item not found</h1>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Only the item ID comes from the request. Ownership is checked in the query.
$itemId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($itemId === false) {
    notFound();
}

try {
    $item = getItemForUser($pdo, $userId, $itemId);   // null when missing or not yours
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if ($item === null) {
    notFound();
}

// Form values start from the database
$errors = [];
$form = [
    'item_name' => $item['Title'],
    'item_description' => $item['Description'] ?? '',
    'goal_amount' => centsToInput((int) $item['GoalCents']),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Build 4: verifyCsrf();
    $result = validate_item($_POST);

    if ($result['errors']) {
        $errors = $result['errors'];
        $form = $result['old'];            // keep what the user typed
    } else {
        try {
            updateItemForUser(
                $pdo,
                $userId,
                $itemId,
                $result['item']['name'],
                $result['item']['description'] === '' ? null : $result['item']['description'],
                $result['item']['goal_cents']
            );
        } catch (PDOException $e) {
            error_log($e->getMessage());
            http_response_code(500);
            exit('Something went wrong. Please try again.');
        }

        $_SESSION['flash_message'] = 'Item updated.';
        header('Location: wishlist.php');
        exit;
    }
}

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

<form action="edit_item.php?id=<?= (int) $itemId ?>" method="post">
    <?= csrfField() ?>
    <label for="item_name">Item name</label>
    <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($form['item_name']) ?>">

    <label for="item_description">Description</label>
    <textarea id="item_description" name="item_description" rows="3"
        maxlength="1000"><?= e($form['item_description']) ?></textarea>

    <label for="goal_amount">Goal amount (AUD)</label>
    <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
        value="<?= e($form['goal_amount']) ?>">

    <button type="submit">Save changes</button>
    <a href="wishlist.php">Cancel</a>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
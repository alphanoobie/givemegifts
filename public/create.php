<?php

require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create-wishlist.php');
    exit;
}

require __DIR__ . '/../includes/items.php';

$pageTitle = 'Form Recieved';
require __DIR__ . '/../includes/header.php';

$old = [
    'couple_names' => trim($_POST['couple_names'] ?? ''),
    'wedding_date' => trim($_POST['wedding_date'] ?? ''),
    'item_name' => trim($_POST['item_name'] ?? ''),
    'item_description' => trim($_POST['item_description'] ?? ''),
    'goal_amount' => trim($_POST['goal_amount'] ?? ''),
];

$item = [
    'item_name' => trim($_POST['item_name'] ?? ''),
    'item_description' => trim($_POST['item_description'] ?? ''),
    'goal_amount' => trim($_POST['goal_amount'] ?? ''),
];

$errors = [];

$validitem = validate_item($item);
if ($validitem['errors']) {
    $errors[] = $validitem['errors'];
}

if ($old['couple_names'] === '') {
    $errors[] = 'Couple names are required';
}

$date = DateTime::createFromFormat('Y-m-d', $_POST['wedding_date']);
if (!$date || $date->format('Y-m-d') != $old['wedding_date']) {
    $errors[] = "Enter a valid date";
} elseif ($date < new DateTime('today')) {
    $errors[] = 'Wedding date cannot be in the past';
}

if ($old['item_name'] === '') {
    $errors[] = 'Item name is required.';
}

$goal = filter_var($old['goal_amount'], FILTER_VALIDATE_FLOAT);
if ($goal === false || $goal <= 0) {
    $errors[] = 'Goal amount must be a number greater than 0.';
}



if ($errors) {
    $_SESSION['flash'] = ['errors' => $errors, 'old' => $old];
    header('Location: create-wishlist.php');
    exit;
}

$_SESSION['wishlist'] = [
    "couple_names" => $old["couple_names"],
    "wedding_date" => $old["wedding_date"],
    'items' => [
        [
            'name' => $old['item_name'],
            'description' => $old['item_description'],
            'goal_cents' => (int) round($goal * 100),
        ]
    ]
];

try {

    $pdo->beginTransaction();
    $wedding = $pdo->prepare('INSERT INTO Weddings 
        (OwnerID, Title, InviteToken, WeddingDate) 
        VALUES (:OwnerID, :Title, :InviteToken, :WeddingDate)');

    $wedding->execute(
        [
            'OwnerID' => 1,
            'Title' => $old['couple_names'],
            'InviteToken' => bin2hex(random_bytes(16)),
            'WeddingDate' => $old['wedding_date']
        ]
    );
    $weddingID = $pdo->lastInsertId();

    $wishlistitem = $pdo->prepare('INSERT INTO WishlistItems (WeddingID, Title, Description, GoalCents, SortOrder) VALUES (:WeddingID, :Title, :Description, :GoalCents, :SortOrder)');
    $wishlistitem->execute([
        'WeddingID' => $weddingID,
        'Title' => $item['item_name'],
        'Description' => $item['item_description'],
        'GoalCents' => ($item['goal_amount']) * 100,
        'SortOrder' => 1
    ]);

    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not create wedding!');
}


header("Location: wishlist.php?wedding=$weddingID");
exit;




?>


<h1>Form received</h1>
<pre><?= e(print_r($_POST, true)) ?></pre>
<p><a href="create-wishlist.php">Back to form</a></p>

<?php require __DIR__ . '/../includes/footer.php';

<?php

require __DIR__.'/../includes/bootsrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create-wishlist.php');
    exit;
}

$pageTitle = 'Form Recieved';
require __DIR__ .'/../includes/header.php';
?>

<h1>Form received</h1>
<pre><?= htmlspecialchars(print_r($_POST, true)) ?></pre>
<p><a href="create-wishlist.php">Back to form</a></p>

<?php require __DIR__ .'/../includes/footer.php';

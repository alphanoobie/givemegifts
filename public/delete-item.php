<?php

require __DIR__ . './../includes/bootsrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['wishlist'])) {
    header('Location: create-wishlist.php');
    exit;

}


$index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);

if ($index !== false && isset($_SESSION['wishlist']['items'][$index])) {
unset($_SESSION['wishlist']['items'][$index]);
$_SESSION['wishlist']['items'] = array_values($_SESSION['wishlist']['items']);

}

header('Location: wishlist.php');
exit;

?>
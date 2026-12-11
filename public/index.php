<?php

require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';

$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php'
    ?>

<h1>Welcome</h1>
<p>Landing page content here.</p>

<?php
try {
    $query = $pdo->query('SELECT * FROM WishlistItems')->fetchall();
    print_r($query);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
} ?>
<?php
require __DIR__ . '/../includes/footer.php'; ?>
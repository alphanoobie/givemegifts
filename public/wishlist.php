<?php 
require __DIR__.'/../includes/bootsrap.php';

$wishlist = $_SESSION['wishlist'] ?? null;

if (!$wishlist){
    header('Location: create-wishlist.php');
    exit;
}

$pageTitle = $wishlist['couple_names'];

require __DIR__.'/../includes/header.php';
?>

<h1><?= e($wishlist['couple_names']) ?></h1>
<p>Wedding date: <?= e($wishlist['wedding_date']) ?></p>

<h2>Items</h2>
<ul>
  <?php foreach ($wishlist['items'] as $item): ?>
    <li>
      <strong><?= e($item['name']) ?></strong>
      &ndash; goal $<?= number_format($item['goal_cents'] / 100, 2) ?>
      <?php if ($item['description'] !== ''): ?>
        <br><?= e($item['description']) ?>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
</ul>

<?php require __DIR__ . '/../includes/footer.php'; ?>
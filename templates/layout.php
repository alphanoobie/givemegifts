<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'My Site') ?></title>
  <link rel="stylesheet" href="/css/style.css">
</head>

<body>
  <header>
    <nav>
      <a href="/index.php">Home</a>
      <a href="/about.php">About</a>
      <a href="/create-wishlist.php">Create Wishlist</a>
      <a href="/wishlist.php">Wishlist</a>
      <?php if (!empty($isLoggedIn)): ?>
        <form action="/handle_logout.php" method="post" style="display:inline">
          <?= \App\Csrf::field() ?>
          <button type="submit">Log out</button>
        </form>
      <?php endif; ?>
    </nav>
  </header>
  <main>
    <?= $content ?>
  </main>
  <footer>
    <p>&copy; <?= date('Y') ?> My Site</p>
  </footer>
</body>

</html>

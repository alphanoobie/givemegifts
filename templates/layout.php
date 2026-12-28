<?php
$layoutMode = $layoutMode ?? 'default'; // 'default' | 'scroll' | 'fx'
$guestHeader = !empty($guestHeader);
$hideFooter = !empty($hideFooter);
$scrollVariant = $scrollVariant ?? '';
$activeNav = $activeNav ?? '';
$titleText = isset($pageTitle) && $pageTitle !== ''
  ? (stripos($pageTitle, 'givemegifts') !== false ? $pageTitle : $pageTitle . ' — givemegifts')
  : 'givemegifts';
$metaDesc = $metaDescription ?? 'Create and share a wedding wishlist with one link so guests can chip in for gifts and experiences.';
$isScroll = $layoutMode === 'scroll';
$isFx = $layoutMode === 'fx';
$initialOpen = !empty($initialOpen);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($metaDesc) ?>">
  <title><?= e($titleText) ?></title>
  <link rel="preload" href="/fonts/figtree-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="/fonts/fraunces-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="/css/style.css">
</head>

<body>
  <?php if ($isScroll): ?>
    <div class="scroll-page<?= $scrollVariant ? ' scroll-page--' . e($scrollVariant) : '' ?>"<?= $initialOpen ? ' data-initial-open="1"' : '' ?>>
  <?php else: ?>
    <div class="site-shell">
  <?php endif; ?>

    <header class="site-header<?= $isScroll ? ' site-header--scroll' : '' ?>">
      <a class="brand-link" href="/index.php">
        <img class="brand-logo" src="/images/logo.png" alt="givemegifts" width="146" height="36">
      </a>

      <?php if ($guestHeader): ?>
        <span class="header-tag">Wedding wishlist</span>
      <?php else: ?>
        <nav class="nav-links" aria-label="Primary">
          <a href="/index.php"<?= $activeNav === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
          <a href="/about.php"<?= $activeNav === 'about' ? ' aria-current="page"' : '' ?>>About</a>
        </nav>

        <div class="header-actions">
          <?php if (!empty($isLoggedIn)): ?>
            <a href="/wishlist.php" class="header-wishlist-link">Your wishlist</a>
            <form action="/handle_logout.php" method="post">
              <?= \App\Csrf::field() ?>
              <button type="submit" class="b s compact">Log out</button>
            </form>
          <?php else: ?>
            <a href="/login.php" class="b compact <?= $isScroll ? 'neutral' : 's' ?>">Log in</a>
            <a href="/signup.php" class="b compact">Create a wishlist</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </header>

    <?php if ($isScroll): ?>
      <?= $content ?>
    <?php else: ?>
      <main class="site-main<?= $isFx ? ' site-main--fx' : '' ?>">
        <?= $content ?>
      </main>
    <?php endif; ?>

    <?php if (!$hideFooter): ?>
      <footer class="site-footer">
        <span>&copy; <?= date('Y') ?> givemegifts</span>
        <a class="r" href="/about.php">About</a>
        <a href="/signup.php">Create a wishlist</a>
        <a href="/login.php">Log in</a>
      </footer>
    <?php endif; ?>

  </div>

  <script src="/js/app.js" defer></script>
</body>

</html>

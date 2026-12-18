<?php
require __DIR__ . '/../includes/bootsrap.php';

// Already logged in: no need to see the form
if (!empty($_SESSION['user_id'])) {
    header('Location: create-wishlist.php');
    exit;
}

// Error and typed email left by the handler (shown once)
$flash  = $_SESSION['login_flash'] ?? [];
unset($_SESSION['login_flash']);
$errors = $flash['errors'] ?? [];
$old    = $flash['old'] ?? [];

$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>

<h1>Log in</h1>

<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="handle_login.php" method="post">
  <!-- Build 4: replace this comment with <?= '' /* csrfField() */ ?> -->

  <label for="email">Email</label>
  <input type="email" id="email" name="email" maxlength="255"
         autocomplete="email" required value="<?= e($old['email'] ?? '') ?>">

  <label for="password">Password</label>
  <input type="password" id="password" name="password" maxlength="72"
         autocomplete="current-password" required>

  <button type="submit">Log in</button>
</form>

<p>No account yet? <a href="signup.php">Sign up</a></p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
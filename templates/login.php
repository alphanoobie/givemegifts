<h1>Log in</h1>

<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="/handle_login.php" method="post">
  <?= \App\Csrf::field() ?>

  <label for="email">Email</label>
  <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
    value="<?= e($old['email'] ?? '') ?>">

  <label for="password">Password</label>
  <input type="password" id="password" name="password" maxlength="72" autocomplete="current-password" required>

  <button type="submit">Log in</button>
</form>

<p>No account yet? <a href="/signup.php">Sign up</a></p>

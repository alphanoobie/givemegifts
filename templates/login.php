<?php require __DIR__ . '/partials/fx.php'; ?>

<div class="box box--auth">
  <h1>Welcome back</h1>
  <p>Log in to manage your wedding wishlist.</p>

  <?php if ($errors): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form action="/handle_login.php" method="post">
    <?= \App\Csrf::field() ?>

    <label for="email">Email
      <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
        placeholder="you@example.com" value="<?= e($old['email'] ?? '') ?>">
    </label>

    <label for="password">Password
      <input type="password" id="password" name="password" maxlength="72" autocomplete="current-password" required
        placeholder="Enter your password">
    </label>

    <div class="form-actions">
      <button type="submit" class="b">Log in</button>
    </div>
  </form>

  <p class="form-helper">Don&rsquo;t have an account? <a href="/signup.php">Sign up</a></p>
</div>

<?php require __DIR__ . '/partials/fx.php'; ?>

<div class="box box--auth">
  <h1>Create your account</h1>
  <p>Create and share your wedding wishlist.</p>

  <?php if ($errors): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form action="/handle_signup.php" method="post">
    <?= \App\Csrf::field() ?>

    <div class="row">
      <label for="firstName">First name
        <input type="text" id="firstName" name="firstName" maxlength="100" autocomplete="given-name" required
          placeholder="First name" value="<?= e($old['firstName'] ?? '') ?>">
      </label>

      <label for="lastName">Last name
        <input type="text" id="lastName" name="lastName" maxlength="100" autocomplete="family-name" required
          placeholder="Last name" value="<?= e($old['lastName'] ?? '') ?>">
      </label>
    </div>

    <label for="email">Email
      <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
        placeholder="you@example.com" value="<?= e($old['email'] ?? '') ?>">
    </label>

    <label for="password">Password
      <input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password"
        required placeholder="At least 10 characters">
    </label>

    <div class="form-actions">
      <button type="submit" class="b">Sign up</button>
    </div>
  </form>

  <p class="form-helper">Already have an account? <a href="/login.php">Log in</a></p>
</div>

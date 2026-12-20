<?php
require __DIR__ . '/../includes/bootsrap.php';

// Already logged in: nothing to sign up for
if (!empty($_SESSION['user_id'])) {
    header('Location: create-wishlist.php');
    exit;
}

// Errors and typed values left by the handler (shown once)
$flash = $_SESSION['signup_flash'] ?? [];
unset($_SESSION['signup_flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];

$pageTitle = 'Sign up';
require __DIR__ . '/../includes/header.php';
?>

<h1>Create your account</h1>

<?php if ($errors): ?>
    <ul class="errors">
        <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form action="handle_signup.php" method="post">
    <!-- Build 4: <?= '' /* csrfField() goes here */ ?> -->
    <? csrfField() ?>

    <label for="firstName">First name</label>
    <input type="text" id="firstName" name="firstName" maxlength="100" autocomplete="given-name" required
        value="<?= e($old['firstName'] ?? '') ?>">

    <label for="lastName">Last name</label>
    <input type="text" id="lastName" name="lastName" maxlength="100" autocomplete="family-name" required
        value="<?= e($old['lastName'] ?? '') ?>">

    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="255" autocomplete="email" required
        value="<?= e($old['email'] ?? '') ?>">

    <label for="password">Password (at least 10 characters)</label>
    <input type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password"
        required>

    <button type="submit">Sign up</button>
</form>

<p>Already have an account? <a href="login.php">Log in</a></p>

<?php require __DIR__ . '/../includes/footer.php'; ?>
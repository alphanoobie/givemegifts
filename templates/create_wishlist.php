<h1>Create your wishlist</h1>

<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="/create.php" method="post">
  <?= \App\Csrf::field() ?>

  <fieldset>
    <legend>The couple</legend>

    <label for="couple_names">Couple names</label>
    <input type="text" id="couple_names" name="couple_names" maxlength="150" required placeholder="Sam &amp; Alex"
      value="<?= e($old['couple_names'] ?? '') ?>">

    <label for="wedding_date">Wedding date</label>
    <input type="date" id="wedding_date" name="wedding_date" required value="<?= e($old['wedding_date'] ?? '') ?>">
  </fieldset>

  <fieldset>
    <legend>First gift</legend>

    <label for="item_name">Item name</label>
    <input type="text" id="item_name" name="item_name" maxlength="150" required
      value="<?= e($old['item_name'] ?? '') ?>">

    <label for="item_description">Description</label>
    <textarea id="item_description" name="item_description" rows="4"
      maxlength="1000"><?= e($old['item_description'] ?? '') ?></textarea>

    <label for="goal_amount">Goal amount (AUD)</label>
    <input type="number" id="goal_amount" name="goal_amount" min="1" step="0.01" required
      value="<?= e($old['goal_amount'] ?? '') ?>">
  </fieldset>

  <button type="submit">Create wishlist</button>
</form>

<h1>Edit item</h1>

<?php if ($errors): ?>
  <ul class="errors">
    <?php foreach ($errors as $error): ?>
      <li><?= e($error) ?></li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<form action="/edit_item.php?id=<?= (int) $itemId ?>" method="post" enctype="multipart/form-data">
  <?= \App\Csrf::field() ?>
  <label for="item_name">Item name</label>
  <input type="text" id="item_name" name="item_name" maxlength="150" required value="<?= e($form['item_name']) ?>">

  <label for="item_description">Description</label>
  <textarea id="item_description" name="item_description" rows="3"
    maxlength="1000"><?= e($form['item_description']) ?></textarea>

  <label for="goal_amount">Goal amount (AUD)</label>
  <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
    value="<?= e($form['goal_amount']) ?>">

  <?php $current = \App\Upload::url($item['ImagePath'] ?? null); ?>
  <?php if ($current): ?>
    <p>Current image:<br>
      <img class="item-image" src="<?= e($current) ?>" alt="Photo of <?= e($item['Title']) ?>">
    </p>
    <label><input type="checkbox" name="remove_image" value="1"> Remove this image</label><br>
  <?php endif; ?>

  <label for="image">Replace image (JPEG, PNG or WebP, max 3 MB)</label>
  <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">

  <button type="submit">Save changes</button>
  <a href="/wishlist.php">Cancel</a>
</form>

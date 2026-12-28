<div class="page-intro" style="max-width:720px">
  <h1>Edit item</h1>
  <p>Update the details or photo for this gift.</p>
</div>

<div class="box" style="width:100%;max-width:720px">
  <?php if ($errors): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <form action="/edit_item.php?id=<?= (int) $itemId ?>" method="post" enctype="multipart/form-data">
    <?= \App\Csrf::field() ?>

    <div class="row">
      <label for="item_name">Item name
        <input type="text" id="item_name" name="item_name" maxlength="150" required
          value="<?= e($form['item_name']) ?>">
      </label>

      <label for="goal_amount">Goal amount (AUD)
        <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
          value="<?= e($form['goal_amount']) ?>">
      </label>
    </div>

    <label for="item_description">Description
      <textarea id="item_description" name="item_description" rows="3"
        maxlength="1000"><?= e($form['item_description']) ?></textarea>
    </label>

    <?php $current = \App\Upload::url($item['ImagePath'] ?? null); ?>
    <?php if ($current): ?>
      <div style="margin-top:20px">
        <div style="font-weight:700;font-size:14px;margin-bottom:8px">Current image</div>
        <img class="item-image" src="<?= e($current) ?>" alt="Photo of <?= e($item['Title']) ?>">
        <div>
          <label class="checkbox-label">
            <input type="checkbox" name="remove_image" value="1">
            Remove this image
          </label>
        </div>
      </div>
    <?php endif; ?>

    <div style="font-weight:700;font-size:14px;margin-top:20px"><?= $current ? 'Replace image' : 'Image (optional)' ?></div>
    <div class="drop">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#6f133a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 16V4M7 9l5-5 5 5M4 15v5h16v-5"></path>
      </svg>
      <b data-drop-title>Drag and drop a photo here</b>
      <span class="drop-hint">or click to browse &middot; JPEG, PNG or WebP, up to 3 MB</span>
      <img class="drop-preview" data-drop-preview alt="" hidden>
      <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Upload replacement gift image">
    </div>

    <div class="form-actions">
      <button type="submit" class="b">Save changes</button>
      <a href="/wishlist.php" class="b s">Cancel</a>
    </div>
  </form>
</div>

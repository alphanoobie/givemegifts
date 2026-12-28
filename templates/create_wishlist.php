<div class="page-intro">
  <h1>Create your wishlist</h1>
  <p>Add your wedding details and the first gift you&rsquo;d love guests to contribute to.</p>

  <?php if ($errors): ?>
    <ul class="errors" role="alert">
      <?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<div class="content-wrap">
  <form class="col col-main" action="/create.php" method="post">
    <?= \App\Csrf::field() ?>

    <fieldset class="box">
      <legend>The couple</legend>
      <div class="row">
        <label for="couple_names">Couple names
          <input type="text" id="couple_names" name="couple_names" maxlength="150" required
            placeholder="e.g. Sam &amp; Alex" value="<?= e($old['couple_names'] ?? '') ?>">
        </label>

        <label for="wedding_date">Wedding date
          <input type="date" id="wedding_date" name="wedding_date" required
            value="<?= e($old['wedding_date'] ?? '') ?>">
        </label>
      </div>
    </fieldset>

    <fieldset class="box">
      <legend>Your first gift</legend>
      <div class="row">
        <label for="item_name">Item name
          <input type="text" id="item_name" name="item_name" maxlength="150" required
            placeholder="e.g. Honeymoon fund" value="<?= e($old['item_name'] ?? '') ?>">
        </label>

        <label for="goal_amount">Goal amount (AUD)
          <input type="number" id="goal_amount" name="goal_amount" min="1" step="0.01" required
            placeholder="0.00" value="<?= e($old['goal_amount'] ?? '') ?>">
        </label>
      </div>

      <label for="item_description">Description
        <textarea id="item_description" name="item_description" rows="4" maxlength="1000"
          placeholder="Tell guests a little about this gift&hellip;"><?= e($old['item_description'] ?? '') ?></textarea>
      </label>
    </fieldset>

    <div>
      <button type="submit" class="b">Create wishlist</button>
    </div>
  </form>

  <aside class="col">
    <div class="box box--blush">
      <h3>What happens next?</h3>
      <p>1. Get your personal wishlist link.</p>
      <p>2. Add photos and more gifts anytime.</p>
      <p>3. Share your link with wedding guests and track contributions in one place.</p>
    </div>
  </aside>
</div>

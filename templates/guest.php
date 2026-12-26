<h1><?= e($wedding['Title']) ?></h1>

<?php if ($notice): ?>
  <p class="notice"><?= e($notice) ?></p>
<?php endif; ?>

<?php if ($cancelled): ?>
  <p class="notice">Payment cancelled. Nothing was charged.</p>
<?php endif; ?>

<p><?= e(date('j F Y', strtotime($wedding['WeddingDate']))) ?></p>

<h2>Wishlist</h2>
<?php if (!$items): ?>
  <p>No items yet. Check back soon.</p>
<?php else: ?>
  <ul>
    <?php foreach ($items as $item): ?>
      <?php
      $itemId = (int) $item['ItemID'];
      $raised = (int) $item['RaisedCents'];
      $goal = (int) $item['GoalCents'];
      $percent = fundedPercent($raised, $goal);
      $barValue = min(100, $percent);
      $names = $contributors[$itemId] ?? [];
      $mine = $flashItem === $itemId;
      $errors = $mine ? ($flash['errors'] ?? []) : [];
      $old = $mine ? ($flash['old'] ?? []) : [];
      $img = \App\Upload::url($item['ImagePath'] ?? null);
      ?>
      <li id="item-<?= $itemId ?>">
        <?php if ($img): ?>
          <img class="item-image" src="<?= e($img) ?>" alt="Photo of <?= e($item['Title']) ?>" loading="lazy">
        <?php endif; ?>

        <strong><?= e($item['Title']) ?></strong>
        <?php if (!empty($item['Description'])): ?>
          <br><?= e($item['Description']) ?>
        <?php endif; ?>
        <br>
        <progress max="100" value="<?= $barValue ?>"
          aria-label="Funding progress for <?= e($item['Title']) ?>"><?= $percent ?>%</progress>
        <span><?= e(formatMoney($raised)) ?> of <?= e(formatMoney($goal)) ?> (<?= $percent ?>%)</span>
        <?php if ($names): ?>
          <br><small>Contributed by <?= e(implode(', ', array_column($names, 'FirstName'))) ?></small>
        <?php endif; ?>

        <details <?= $mine ? 'open' : '' ?>>
          <summary>Contribute to this gift</summary>

          <?php if ($errors): ?>
            <ul class="errors">
              <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <form class="contribute-form" action="/contribute.php" method="post">
            <?= \App\Csrf::field() ?>
            <input type="hidden" name="t" value="<?= e($token) ?>">
            <input type="hidden" name="item" value="<?= $itemId ?>">

            <label for="amount-<?= $itemId ?>">Amount (AUD)</label>
            <input type="number" id="amount-<?= $itemId ?>" name="amount"
              min="<?= e((string) $minAmount) ?>" max="<?= e((string) $maxAmount) ?>"
              step="0.01" required value="<?= e($old['amount'] ?? '') ?>">

            <label for="name-<?= $itemId ?>">Your name</label>
            <input type="text" id="name-<?= $itemId ?>" name="guest_name" maxlength="100" autocomplete="name" required
              value="<?= e($old['guest_name'] ?? '') ?>">

            <label for="email-<?= $itemId ?>">Your email</label>
            <input type="email" id="email-<?= $itemId ?>" name="guest_email" maxlength="255" autocomplete="email"
              required value="<?= e($old['guest_email'] ?? '') ?>">

            <label for="msg-<?= $itemId ?>">Message (optional)</label>
            <textarea id="msg-<?= $itemId ?>" name="message" rows="2"
              maxlength="500"><?= e($old['message'] ?? '') ?></textarea>

            <button type="submit">Continue to payment</button>
          </form>
        </details>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<h2>Total</h2>
<progress max="100" value="<?= min(100, $totalPercent) ?>"><?= $totalPercent ?>%</progress>
<p>
  <strong><?= e(formatMoney($totals['raised'])) ?></strong>
  raised of <?= e(formatMoney($totals['goal'])) ?> (<?= $totalPercent ?>%)
</p>

<script>
  document.querySelectorAll('form.contribute-form').forEach(function (form) {
    var button = form.querySelector('button[type="submit"]');
    form.addEventListener('submit', function () {
      button.disabled = true;
      button.textContent = 'Redirecting to payment...';
    });
    // Coming back from Stripe with the Back button restores the old page state
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) {
        button.disabled = false;
        button.textContent = 'Continue to payment';
      }
    });
  });
</script>

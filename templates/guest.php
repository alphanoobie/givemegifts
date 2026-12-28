<?php
$flashErrors = $flash['errors'] ?? [];
$flashOld = $flash['old'] ?? [];
$flashItemTitle = '';
if ($flashItem > 0) {
    foreach ($items as $it) {
        if ((int) $it['ItemID'] === $flashItem) {
            $flashItemTitle = (string) $it['Title'];
            break;
        }
    }
}
$presets = array_filter([25, 50, 100], static fn(int $amt): bool => $amt >= $minAmount && $amt <= $maxAmount);
?>

<div class="track">
  <div class="pin">
    <main class="hero">
      <div class="hero-copy">
        <h1 class="hero-title hero-title--guest"><?= e($wedding['Title']) ?></h1>
        <p class="hero-date"><?= e(date('j F Y', strtotime($wedding['WeddingDate']))) ?></p>
        <p class="hero-subtitle">Thank you for celebrating with us! Scroll to open our wishlist.</p>
      </div>

      <div class="hero-art">
        <?php require __DIR__ . '/partials/hero_stage.php'; ?>
      </div>

      <button type="button" class="cue" aria-label="Open the wishlist">&darr;</button>
    </main>

    <section class="how" aria-labelledby="guest-wishlist-heading">
      <h2 id="guest-wishlist-heading" data-reveal>Our wishlist</h2>

      <?php if ($notice || $cancelled): ?>
        <div class="guest-notices" data-reveal>
          <?php if ($notice): ?>
            <p class="notice" role="status"><?= e($notice) ?></p>
          <?php endif; ?>
          <?php if ($cancelled): ?>
            <p class="notice" role="status">Payment cancelled. Nothing was charged.</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!$items): ?>
        <div class="card guest-card" style="max-width:440px;width:100%">
          <p style="margin:0;color:var(--ink-muted)">No items yet. Check back soon.</p>
        </div>
      <?php else: ?>
        <div class="cards cards--guest">
          <?php foreach ($items as $item): ?>
            <?php
            $itemId = (int) $item['ItemID'];
            $raised = (int) $item['RaisedCents'];
            $goal = (int) $item['GoalCents'];
            $percent = fundedPercent($raised, $goal);
            $barValue = min(100, $percent);
            $names = $contributors[$itemId] ?? [];
            $img = \App\Upload::url($item['ImagePath'] ?? null);
            ?>
            <article class="card guest-card" id="item-<?= $itemId ?>">
              <?php if ($img): ?>
                <img class="card-photo" src="<?= e($img) ?>" alt="Photo of <?= e($item['Title']) ?>" loading="lazy">
              <?php else: ?>
                <div class="card-photo item-image-placeholder" aria-hidden="true"></div>
              <?php endif; ?>

              <h3 style="margin:14px 0 6px"><?= e($item['Title']) ?></h3>
              <?php if (!empty($item['Description'])): ?>
                <p><?= e($item['Description']) ?></p>
              <?php endif; ?>

              <p style="margin:12px 0 8px;font-weight:700">
                <?= e(formatMoney($raised)) ?> raised of <?= e(formatMoney($goal)) ?> AUD
              </p>

              <div class="bar" role="progressbar" aria-valuenow="<?= $barValue ?>" aria-valuemin="0" aria-valuemax="100"
                aria-label="Funding progress for <?= e($item['Title']) ?>">
                <i style="width:<?= $barValue ?>%"></i>
              </div>

              <?php if ($names): ?>
                <p class="contributors-summary">
                  Contributed by <?= e(implode(', ', array_column($names, 'FirstName'))) ?>
                </p>
              <?php endif; ?>

              <button type="button" class="b compact" style="margin-top:16px"
                data-open-contribute
                data-item-id="<?= $itemId ?>"
                data-item-title="<?= e($item['Title']) ?>">
                Contribute to this gift
              </button>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <p style="margin:0;font-size:14px;color:var(--ink-muted)" data-reveal>All amounts in AUD</p>
    </section>

    <aside class="total-float" aria-label="Wishlist total">
      <strong>Wishlist total</strong>
      <p><?= e(formatMoney($totals['raised'])) ?> raised of <?= e(formatMoney($totals['goal'])) ?> AUD</p>
      <div class="bar" role="progressbar" aria-valuenow="<?= min(100, $totalPercent) ?>" aria-valuemin="0" aria-valuemax="100"
        aria-label="Total wishlist progress">
        <i style="width:<?= min(100, $totalPercent) ?>%"></i>
      </div>
    </aside>

    <?php require __DIR__ . '/partials/flybox.php'; ?>
  </div>
</div>

<!-- Contribute Modal (matches 8_contribute design) -->
<div class="modal-backdrop" id="contribute-modal" role="dialog" aria-modal="true" aria-labelledby="contribute-heading"
  data-open-on-load="<?= $flashItem > 0 && $flashErrors ? '1' : '0' ?>" hidden>
  <div class="box box--modal">
    <div class="modal-header">
      <div>
        <h2 id="contribute-heading">Contribute to a gift</h2>
        <p>For <?= e($wedding['Title']) ?> &middot; <span id="contribute-item-title"><?= e($flashItemTitle) ?></span></p>
      </div>
      <button type="button" class="b s modal-close" id="contribute-close" aria-label="Close">&times;</button>
    </div>

    <?php if ($flashErrors): ?>
      <ul class="errors" id="contribute-errors" role="alert">
        <?php foreach ($flashErrors as $error): ?>
          <li><?= e($error) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form id="contribute-form" action="/contribute.php" method="post">
      <?= \App\Csrf::field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <input type="hidden" id="contribute-item-id" name="item" value="<?= $flashItem > 0 ? $flashItem : '' ?>">

      <label for="contribute-amount">Amount (AUD)
        <input type="number" id="contribute-amount" name="amount"
          min="<?= e((string) $minAmount) ?>" max="<?= e((string) $maxAmount) ?>"
          step="0.01" required placeholder="0.00" value="<?= e($flashOld['amount'] ?? '') ?>">
      </label>

      <?php if ($presets): ?>
        <div class="preset-amounts" role="group" aria-label="Quick amount choices">
          <?php foreach ($presets as $preset): ?>
            <button type="button" class="b s compact preset-btn" data-amount="<?= (int) $preset ?>">$<?= (int) $preset ?></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="row">
        <label for="contribute-name">Your name
          <input type="text" id="contribute-name" name="guest_name" maxlength="100" autocomplete="name" required
            placeholder="Full name" value="<?= e($flashOld['guest_name'] ?? '') ?>">
        </label>

        <label for="contribute-email">Your email
          <input type="email" id="contribute-email" name="guest_email" maxlength="255" autocomplete="email" required
            placeholder="you@example.com" value="<?= e($flashOld['guest_email'] ?? '') ?>">
        </label>
      </div>

      <label for="contribute-message">Message (optional)
        <textarea id="contribute-message" name="message" rows="2" maxlength="500"
          placeholder="Leave a note for the couple&hellip;"><?= e($flashOld['message'] ?? '') ?></textarea>
      </label>

      <div class="form-actions">
        <button type="submit" class="b">Continue to payment</button>
      </div>
      <p class="form-helper">You&rsquo;ll review your contribution before paying.</p>
    </form>
  </div>
</div>

<?php
$weddingDateRaw = $wedding['WeddingDate'] ?? '';
$weddingDateFmt = $weddingDateRaw ? date('j F Y', strtotime($weddingDateRaw)) : '';
$totalContributions = 0;
foreach ($items as $it) {
    $totalContributions += (int) ($it['ContributorCount'] ?? 0);
}
$itemCount = count($items);
?>

<div class="page-intro">
  <div class="row">
    <div>
      <h1><?= e($wedding['Title']) ?></h1>
      <?php if ($weddingDateFmt): ?>
        <p style="margin:6px 0 0;color:var(--ink-muted);font-weight:700"><?= e($weddingDateFmt) ?></p>
      <?php endif; ?>
    </div>
    <div class="r">
      <a href="<?= e(guestUrl($wedding['InviteToken'])) ?>" class="b s" target="_blank" rel="noopener">Preview guest wishlist</a>
    </div>
  </div>

  <?php if ($message): ?>
    <p class="notice" role="status"><?= e($message) ?></p>
  <?php endif; ?>
</div>

<div class="content-wrap">
  <div class="col col-main">
    <section class="box" aria-labelledby="wishlist-items-heading">
      <h2 id="wishlist-items-heading" style="margin-bottom:20px">Wishlist</h2>

      <?php if (!$items): ?>
        <p style="color:var(--ink-muted)">No items yet. Add your first gift below.</p>
      <?php else: ?>
        <ul class="item-list">
          <?php foreach ($items as $item): ?>
            <?php
            $raised = (int) $item['RaisedCents'];
            $goal = (int) $item['GoalCents'];
            $paidBy = (int) $item['ContributorCount'];
            $percent = fundedPercent($raised, $goal);
            $barValue = min(100, $percent);
            $guests = $contributorsByItem[(int) $item['ItemID']] ?? [];
            $img = \App\Upload::url($item['ImagePath'] ?? null);
            ?>
            <li class="item-row">
              <?php if ($img): ?>
                <img class="item-thumb" src="<?= e($img) ?>" alt="Photo of <?= e($item['Title']) ?>" loading="lazy">
              <?php else: ?>
                <div class="item-thumb item-image-placeholder" aria-hidden="true"></div>
              <?php endif; ?>

              <div class="item-body">
                <h3><?= e($item['Title']) ?></h3>
                <?php if (!empty($item['Description'])): ?>
                  <p><?= e($item['Description']) ?></p>
                <?php endif; ?>

                <p><strong><?= e(formatMoney($raised)) ?> raised of <?= e(formatMoney($goal)) ?> AUD</strong></p>
                <div class="bar" role="progressbar" aria-valuenow="<?= $barValue ?>" aria-valuemin="0" aria-valuemax="100"
                  aria-label="Funding progress for <?= e($item['Title']) ?>">
                  <i style="width:<?= $barValue ?>%"></i>
                </div>
                <p class="item-meta"><?= $percent ?>% &middot; <?= $paidBy ?> <?= $paidBy === 1 ? 'contributor' : 'contributors' ?></p>

                <?php if ($guests): ?>
                  <ul class="contributors">
                    <?php foreach ($guests as $g): ?>
                      <li>
                        <strong><?= e($g['GuestName']) ?></strong>
                        <small><?= e(date('j M Y', strtotime($g['CreatedAt']))) ?></small>
                        <?php if ($g['Message'] !== null && $g['Message'] !== ''): ?>
                          <br><?= e($g['Message']) ?>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <div class="row" style="margin-top:16px">
                  <a href="/edit_item.php?id=<?= (int) $item['ItemID'] ?>" class="b s compact">Edit</a>

                  <?php if ((int) $item['ContributionCount'] === 0): ?>
                    <form action="/delete_item.php" method="post" style="display:inline;margin:0"
                      onsubmit="return confirm('Delete this item permanently?');">
                      <?= \App\Csrf::field() ?>
                      <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
                      <button type="submit" class="b s compact">Delete</button>
                    </form>
                  <?php else: ?>
                    <form action="/archive_item.php" method="post" style="display:inline;margin:0"
                      onsubmit="return confirm('Archive this item? It will be hidden from the list.');">
                      <?= \App\Csrf::field() ?>
                      <input type="hidden" name="item" value="<?= (int) $item['ItemID'] ?>">
                      <button type="submit" class="b s compact">Archive</button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="box" aria-labelledby="add-item-heading">
      <h2 id="add-item-heading">Add an item</h2>

      <?php if ($errors): ?>
        <ul class="errors" role="alert">
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form action="/add_item.php" method="post" enctype="multipart/form-data">
        <?= \App\Csrf::field() ?>

        <div class="row">
          <label for="item_name">Item name
            <input type="text" id="item_name" name="item_name" maxlength="150" required
              placeholder="e.g. Dinner for two" value="<?= e($old['item_name'] ?? '') ?>">
          </label>

          <label for="goal_amount">Goal amount (AUD)
            <input type="number" id="goal_amount" name="goal_amount" min="0.01" step="0.01" required
              placeholder="0.00" value="<?= e($old['goal_amount'] ?? '') ?>">
          </label>
        </div>

        <label for="item_description">Description
          <textarea id="item_description" name="item_description" rows="3" maxlength="1000"
            placeholder="Tell guests a little about this gift&hellip;"><?= e($old['item_description'] ?? '') ?></textarea>
        </label>

        <div style="font-weight:700;font-size:14px;margin-top:16px">Image (optional)</div>
        <div class="drop">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#6f133a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 16V4M7 9l5-5 5 5M4 15v5h16v-5"></path>
          </svg>
          <b data-drop-title>Drag and drop a photo here</b>
          <span class="drop-hint">or click to browse &middot; JPEG, PNG or WebP, up to 3 MB</span>
          <img class="drop-preview" data-drop-preview alt="" hidden>
          <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Upload a gift image">
        </div>

        <div class="form-actions">
          <button type="submit" class="b">Add item</button>
        </div>
      </form>
    </section>
  </div>

  <aside class="col">
    <section class="box" aria-labelledby="share-heading">
      <h2 id="share-heading">Share with guests</h2>
      <p>Anyone with this link can see your wishlist.</p>
      <input type="text" id="guest-link" readonly value="<?= e(guestUrl($wedding['InviteToken'])) ?>" aria-label="Shareable guest wishlist link">
      <div class="row" style="margin-top:14px">
        <button type="button" id="copy-link" class="b s compact">Copy link</button>
        <span id="copy-status" class="copy-status" aria-live="polite"></span>
      </div>
    </section>

    <section class="box" id="invite" aria-labelledby="invite-heading">
      <h2 id="invite-heading">Email invitations</h2>

      <?php if ($inviteErrors): ?>
        <ul class="errors" role="alert">
          <?php foreach ($inviteErrors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form action="/send_invites.php" method="post">
        <?= \App\Csrf::field() ?>
        <label for="emails">Guest email addresses (up to <?= (int) $maxInvitesPerSend ?>)
          <textarea id="emails" name="emails" rows="4" maxlength="10000" required
            placeholder="guest@example.com"><?= e($inviteOld['emails'] ?? '') ?></textarea>
        </label>
        <p class="form-helper" style="margin-top:6px">Separate with commas, spaces, or new lines.</p>
        <div style="margin-top:16px">
          <button type="submit" class="b s compact">Send invitations</button>
        </div>
      </form>
    </section>

    <section class="box box--blush" aria-labelledby="total-heading">
      <h3 id="total-heading">Total contributions</h3>
      <p><strong><?= e(formatMoney($totals['raised'])) ?> raised of <?= e(formatMoney($totals['goal'])) ?> AUD</strong></p>
      <div class="bar" role="progressbar" aria-valuenow="<?= min(100, $totalPercent) ?>" aria-valuemin="0" aria-valuemax="100"
        aria-label="Total wishlist funding progress">
        <i style="width:<?= min(100, $totalPercent) ?>%"></i>
      </div>
      <p class="item-meta">
        <?= $totalPercent ?>% funded &middot;
        <?= $totalContributions ?> <?= $totalContributions === 1 ? 'contribution' : 'contributions' ?>
        across <?= $itemCount ?> <?= $itemCount === 1 ? 'gift' : 'gifts' ?>
      </p>
    </section>
  </aside>
</div>

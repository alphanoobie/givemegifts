<div class="track">
  <div class="pin">
    <main class="hero">
      <div class="hero-copy">
        <h1 class="hero-title">Your wedding wishlist, shared with one link.</h1>
        <div class="hero-cta-wrap">
          <a href="/signup.php" class="gift">
            <span class="pop" aria-hidden="true" style="background:#e9b96e;--x:-90px;--y:-52px"></span>
            <span class="pop" aria-hidden="true" style="background:#f98b95;--x:-46px;--y:-76px"></span>
            <span class="pop" aria-hidden="true" style="background:#fbb9c0;--x:4px;--y:-86px"></span>
            <span class="pop" aria-hidden="true" style="background:#6f133a;--x:52px;--y:-72px"></span>
            <span class="pop" aria-hidden="true" style="background:#e9b96e;--x:92px;--y:-46px"></span>
            <svg class="spark" aria-hidden="true" width="22" height="22" viewBox="0 0 20 20" style="left:-30px;top:2px"><path d="M10 0l2.5 7.5L20 10l-7.5 2.5L10 20l-2.5-7.5L0 10l7.5-2.5z" fill="#d99a3d"></path></svg>
            <svg class="spark" aria-hidden="true" width="16" height="16" viewBox="0 0 20 20" style="right:-24px;top:-8px;animation-delay:.6s"><path d="M10 0l2.5 7.5L20 10l-7.5 2.5L10 20l-2.5-7.5L0 10l7.5-2.5z" fill="#f98b95"></path></svg>
            <svg class="spark" aria-hidden="true" width="18" height="18" viewBox="0 0 20 20" style="right:-30px;bottom:2px;animation-delay:1.1s"><path d="M10 0l2.5 7.5L20 10l-7.5 2.5L10 20l-2.5-7.5L0 10l7.5-2.5z" fill="#d99a3d"></path></svg>
            <span class="lid" aria-hidden="true">
              <svg width="52" height="24" viewBox="0 0 52 24">
                <path d="M26 21C16-4-2 4 5 14c5 8 14 8 21 7zM26 21C36-4 54 4 47 14c-5 8-14 8-21 7z" fill="#fdd5da" stroke="#6f133a" stroke-width="2"></path>
                <circle cx="26" cy="20" r="4" fill="#fbb9c0"></circle>
              </svg>
            </span>
            <span class="gift-body">Create your wishlist</span>
          </a>
        </div>
      </div>

      <div class="hero-art">
        <?php require __DIR__ . '/partials/hero_stage.php'; ?>
      </div>

      <button type="button" class="cue" aria-label="See how it works">&darr;</button>
    </main>

    <section class="how" aria-labelledby="how-heading">
      <h2 id="how-heading" data-reveal>From &ldquo;yes&rdquo; to gifted.</h2>
      <div class="cards">
        <div class="card">
          <div class="icon">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#6f133a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
          </div>
          <h3>1. Create your wishlist</h3>
          <p>Add your names, wedding date and the gifts or experiences you&rsquo;re saving for.</p>
        </div>
        <div class="card">
          <div class="icon">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#6f133a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1M14 11a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"></path></svg>
          </div>
          <h3>2. Share one link</h3>
          <p>Send it with your invitations, in a group chat or by email.</p>
        </div>
        <div class="card">
          <div class="icon">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#6f133a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v9h16v-9M2 7h20v5H2zM12 7v14M12 7C9 1 3 4 8 7M12 7c3-6 9-3 4 0"></path></svg>
          </div>
          <h3>3. Let guests chip in</h3>
          <p>Guests choose a gift and an amount. You track contributions in one place.</p>
        </div>
      </div>
      <a href="/signup.php" class="b" style="height:52px;padding:0 28px;font-size:16px" data-reveal>Start your wishlist</a>
    </section>

    <?php require __DIR__ . '/partials/flybox.php'; ?>
  </div>
</div>

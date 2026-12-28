<?php require __DIR__ . '/partials/fx.php'; ?>

<div class="box box--modal" style="text-align:center">
  <svg class="gbox" width="200" height="206" viewBox="362 895 404 415" aria-hidden="true">
    <defs>
      <clipPath id="thankyou-body-clip"><path d="M369 1056L565 1093L758 1051V1258L565 1312L369 1257Z"></path></clipPath>
      <clipPath id="thankyou-lid-clip"><path d="M360 983L440 966L436 938L478 895L527 914L565 966L608 912L662 893L702 940L698 970L768 988V1056L706 1066L702 1096L668 1090L640 1075L565 1097L490 1083L458 1112L422 1096L424 1068L360 1058Z"></path></clipPath>
    </defs>
    <path d="M369 1058L565 1018L758 1053L565 1095Z" fill="#4a0a26"></path>
    <image href="/images/hero-couple.png" width="1122" height="1402" clip-path="url(#thankyou-body-clip)"></image>
    <g class="boxlid" style="transform-origin:565px 1030px">
      <image href="/images/hero-couple.png" width="1122" height="1402" clip-path="url(#thankyou-lid-clip)"></image>
    </g>
  </svg>

  <h1>Thank you!</h1>
  <p>We&rsquo;re confirming your payment. This usually takes a few seconds, and your contribution will appear on the wishlist once it&rsquo;s confirmed.</p>
  <p style="padding:14px 16px;border-radius:16px;background:var(--bg-blush);font-size:14px">
    If it hasn&rsquo;t appeared after a few minutes, please check back later.
  </p>

  <div class="form-actions" style="justify-content:center">
    <a href="<?= e($backUrl) ?>" class="b">Back to the wishlist</a>
  </div>
</div>

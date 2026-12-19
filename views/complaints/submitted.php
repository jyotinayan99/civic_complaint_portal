<?php declare(strict_types=1); ?>
<section class="confirmation-card">
    <div class="confirmation-icon"><?= portal_icon('check') ?></div>
    <span class="eyebrow eyebrow-accent">REPORT RECEIVED</span><h2>Your complaint is in the system.</h2>
    <p class="muted">Keep this reference so you can find your report later.</p>
    <div class="reference-box"><span>COMPLAINT REFERENCE</span><strong><?= e($reference) ?></strong></div>
    <?php if ($trackingToken !== null): ?>
        <div class="alert alert-info"><strong>Save your private tracking token.</strong><p>This token is shown only once. The reference by itself cannot reveal complaint details.</p><code><?= e($trackingToken) ?></code></div>
        <a class="button button-primary" href="/track">Track this complaint</a>
    <?php else: ?>
        <p class="muted">Status updates will appear in your account.</p><a class="button button-primary" href="/complaints/<?= rawurlencode($reference) ?>">View complaint details</a>
    <?php endif; ?>
</section>

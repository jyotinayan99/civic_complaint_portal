<?php declare(strict_types=1); ?>
<section class="auth-wrap"><div class="auth-card">
    <span class="eyebrow eyebrow-accent">PRIVATE COMPLAINT TRACKING</span><h2>Find your complaint</h2><p class="muted">Enter both the reference and the private tracking token you saved when submitting.</p>
    <?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="/track" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label>Complaint reference<input name="reference" placeholder="CC-2026-XXXXXXXX" required autocomplete="off"></label>
        <label>Private tracking token<input name="tracking_token" required autocomplete="off"></label>
        <button class="button button-primary button-full" type="submit">View complaint</button>
    </form>
    <p class="auth-foot"><a href="/">Return to the portal</a></p>
</div></section>

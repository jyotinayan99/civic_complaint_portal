<?php declare(strict_types=1); ?>
<section class="auth-wrap"><div class="auth-card">
    <span class="eyebrow eyebrow-accent">WELCOME BACK</span><h2>Sign in to your account</h2><p class="muted">Access your complaints and updates.</p>
    <?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="/login" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label>Email address<input name="email" type="email" autocomplete="email" required></label>
        <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
        <button class="button button-primary button-full" type="submit">Sign in</button>
    </form>
    <p class="auth-foot">New to Civic Portal? <a href="/register">Create a citizen account</a></p>
</div></section>

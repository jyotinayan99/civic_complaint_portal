<?php declare(strict_types=1); ?>
<section class="auth-wrap"><div class="auth-card">
    <span class="eyebrow eyebrow-accent">JOIN YOUR COMMUNITY</span><h2>Create a citizen account</h2><p class="muted">Save your reports and get notified when they change.</p>
    <?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="/register" class="form-stack">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label>Your name<input name="name" autocomplete="name" maxlength="100" required><?= field_error($errors, 'name') ?></label>
        <label>Email address<input name="email" type="email" autocomplete="email" required><?= field_error($errors, 'email') ?></label>
        <label>Password <span class="field-hint">At least 10 characters</span><input name="password" type="password" autocomplete="new-password" minlength="10" required><?= field_error($errors, 'password') ?></label>
        <button class="button button-primary button-full" type="submit">Create account</button>
    </form>
    <p class="auth-foot">Already registered? <a href="/login">Sign in</a></p>
</div></section>

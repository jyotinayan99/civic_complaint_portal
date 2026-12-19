<?php declare(strict_types=1); ?>
<section class="auth-wrap"><div class="auth-card error-card"><span class="eyebrow eyebrow-accent">CIVIC PORTAL</span><h2><?= e($title ?? 'Unable to continue') ?></h2><p class="muted"><?= e($message) ?></p>
    <?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="button-row"><a class="button button-primary" href="/">Return home</a><?php if ($user): ?><a class="button button-outline" href="/dashboard">Open dashboard</a><?php else: ?><a class="button button-outline" href="/login">Sign in</a><?php endif; ?></div>
</div></section>

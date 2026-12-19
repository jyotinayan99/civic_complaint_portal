<?php
declare(strict_types=1);

$isAuthenticated = $user instanceof \CivicPortal\Domain\Entities\User;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Report and follow local public service issues with Civic Complaint Portal.">
    <title><?= e($title ?? 'Civic Complaint Portal') ?> · Civic Portal</title>
    <link rel="stylesheet" href="/assets/css/app.css">
    <script src="/assets/js/app.js" defer></script>
</head>
<body>
<?php if ($isAuthenticated): ?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand brand-sidebar" href="/dashboard"><span class="brand-mark">C</span><span>Civic<span class="brand-light">Portal</span></span></a>
            <div class="sidebar-label">WORKSPACE</div>
            <nav class="side-nav" aria-label="Main navigation">
                <a href="/dashboard"><?= portal_icon('home') ?>Dashboard</a>
                <a href="/complaints"><?= portal_icon('list') ?><?= $user->role === \CivicPortal\Domain\Enums\Role::Engineer ? 'Assigned complaints' : 'Complaints' ?></a>
                <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Administrator): ?>
                    <a href="/admin/users"><?= portal_icon('users') ?>User management</a>
                <?php endif; ?>
                <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Citizen): ?>
                    <a href="/complaints/new"><?= portal_icon('plus') ?>Report a complaint</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-bottom">
                <a href="/notifications"><?= portal_icon('bell') ?>Notifications</a>
                <div class="sidebar-account"><span class="avatar"><?= e(strtoupper(substr($user->name, 0, 1))) ?></span><span><strong><?= e($user->name) ?></strong><small><?= e($user->role->value) ?></small></span></div>
                <form method="post" action="/logout"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button class="nav-button" type="submit">Sign out</button></form>
            </div>
        </aside>
        <div class="main-column">
            <header class="topbar">
                <button class="icon-button mobile-menu" type="button" aria-label="Toggle navigation" aria-expanded="false" data-sidebar-toggle><?= portal_icon('menu') ?></button>
                <div><div class="eyebrow">CIVIC SERVICES</div><h1><?= e($title ?? 'Dashboard') ?></h1></div>
                <a class="icon-button notification-link" href="/notifications" aria-label="Notifications"><?= portal_icon('bell') ?></a>
            </header>
            <main class="page-content">
                <?php if ($notice !== ''): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>
                <?= $content ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <header class="public-header">
        <a class="brand" href="/"><span class="brand-mark">C</span><span>Civic<span class="brand-light">Portal</span></span></a>
        <nav aria-label="Main navigation" class="public-nav">
            <a href="/track">Track a complaint</a>
            <a href="/login">Sign in</a>
            <a class="button button-primary button-small" href="/register">Create account</a>
        </nav>
    </header>
    <main>
        <?php if ($notice !== ''): ?><div class="alert alert-success public-notice" role="status"><?= e($notice) ?></div><?php endif; ?>
        <?= $content ?>
    </main>
    <footer class="public-footer"><span>© <?= date('Y') ?> Civic Complaint Portal</span><span>Working together for better local services.</span></footer>
<?php endif; ?>
</body>
</html>

<?php
declare(strict_types=1);

$activeCount = (int) ($stats['New'] + $stats['Assigned'] + $stats['In Progress']);
$totalCount = array_sum($stats);
?>
<section class="dashboard-welcome"><div><span class="eyebrow"><?= e($user->role->value) ?> WORKSPACE</span><h2><?= $user->role === \CivicPortal\Domain\Enums\Role::Administrator ? 'Good day, ' : 'Welcome, ' ?><?= e($user->name) ?></h2><p class="muted"><?= $user->role === \CivicPortal\Domain\Enums\Role::Engineer ? 'Here are the complaints assigned to you.' : 'Here is the latest activity across your service requests.' ?></p></div>
    <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Citizen): ?><a class="button button-accent" href="/complaints/new"><?= portal_icon('plus') ?> Report a complaint</a><?php endif; ?>
</section>
<section class="stats-grid" aria-label="Complaint statistics">
    <article class="stat-card"><span>All complaints</span><strong><?= $totalCount ?></strong><small>In your workspace</small></article>
    <article class="stat-card"><span>Needs attention</span><strong><?= $activeCount ?></strong><small>New, assigned or in progress</small></article>
    <article class="stat-card"><span>Resolved</span><strong><?= (int) $stats['Resolved'] ?></strong><small>Awaiting review or complete</small></article>
    <article class="stat-card"><span>Closed</span><strong><?= (int) $stats['Closed'] ?></strong><small>Verified and closed</small></article>
</section>
<section class="dashboard-grid">
    <div class="panel dashboard-recent">
        <div class="panel-heading"><div><span class="eyebrow">LATEST ACTIVITY</span><h3>Recent complaints</h3></div><a class="text-link" href="/complaints">View all <?= portal_icon('arrow') ?></a></div>
        <?php if ($recent !== []): ?><div class="table-wrap"><table><thead><tr><th>Complaint</th><th>Status</th><th>Updated</th></tr></thead><tbody>
        <?php foreach ($recent as $item): ?><tr><td><a class="table-link" href="/complaints/<?= rawurlencode($item['reference']) ?>"><?= e($item['title']) ?></a><small><?= e($item['reference']) ?> · <?= e($item['category']) ?></small></td><td><span class="status-badge <?= e(status_class($item['status'])) ?>"><?= e($item['status']) ?></span></td><td><?= e(substr((string) $item['updated_at'], 0, 10)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php else: ?><div class="empty-state"><span class="empty-symbol"><?= portal_icon('list') ?></span><h3>No complaints yet</h3><p>When reports are submitted, they will appear here.</p><?php if ($user->role === \CivicPortal\Domain\Enums\Role::Citizen): ?><a class="text-link" href="/complaints/new">Submit your first complaint →</a><?php endif; ?></div><?php endif; ?>
    </div>
    <aside class="panel status-panel">
        <span class="eyebrow">STATUS OVERVIEW</span><h3>Complaint status</h3>
        <?php foreach ($stats as $status => $amount): ?><div class="distribution-row"><span class="distribution-label"><i class="distribution-dot <?= e(status_class($status)) ?>"></i><?= e($status) ?></span><strong><?= (int) $amount ?></strong><div class="distribution-bar"><span style="width:<?= $totalCount > 0 ? (int) round($amount / $totalCount * 100) : 0 ?>%"></span></div></div><?php endforeach; ?>
    </aside>
</section>
<?php if ($user->role === \CivicPortal\Domain\Enums\Role::Administrator): ?>
    <section class="dashboard-grid admin-analytics">
        <div class="panel"><div class="panel-heading"><div><span class="eyebrow">REPORTING</span><h3>Categories</h3></div></div>
            <?php foreach ($categories as $row): ?><div class="distribution-row"><span class="distribution-label"><?= e($row['category']) ?></span><strong><?= (int) $row['amount'] ?></strong></div><?php endforeach; ?>
            <?php if ($categories === []): ?><p class="muted">Category totals will appear after reports arrive.</p><?php endif; ?>
        </div>
        <div class="panel"><div class="panel-heading"><div><span class="eyebrow">TEAM CAPACITY</span><h3>Engineer workload</h3></div><a class="text-link" href="/admin/users">Manage users</a></div>
            <?php foreach ($workloads as $engineer): ?><div class="workload-row"><span class="avatar avatar-small"><?= e(strtoupper(substr($engineer['name'], 0, 1))) ?></span><span><?= e($engineer['name']) ?></span><strong><?= (int) $engineer['workload'] ?></strong></div><?php endforeach; ?>
            <?php if ($workloads === []): ?><p class="muted">No active engineers are registered.</p><?php endif; ?>
        </div>
    </section>
<?php endif; ?>

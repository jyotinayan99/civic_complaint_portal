<?php declare(strict_types=1); ?>
<section class="page-heading-row"><div><span class="eyebrow">CASE MANAGEMENT</span><h2>Your complaints</h2><p class="muted"><?= (int) $listing['total'] ?> records</p></div>
    <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Citizen): ?><a class="button button-accent" href="/complaints/new"><?= portal_icon('plus') ?> New complaint</a><?php endif; ?>
</section>
<form class="filter-panel" method="get" action="/complaints">
    <label class="search-field">Search<input name="q" value="<?= e($filters['q']) ?>" placeholder="Reference, title, citizen…"></label>
    <label>Status<select name="status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></label>
    <label>Category<select name="category"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= e($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></label>
    <label>Sort<select name="sort"><option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Oldest first</option><option value="title" <?= $filters['sort'] === 'title' ? 'selected' : '' ?>>Title</option><option value="status" <?= $filters['sort'] === 'status' ? 'selected' : '' ?>>Status</option></select></label>
    <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Administrator): ?><label>Engineer<input name="engineer" value="<?= e($filters['engineer']) ?>" placeholder="Assigned engineer"></label><?php endif; ?>
    <button class="button button-primary" type="submit">Apply filters</button><a class="button button-quiet" href="/complaints">Reset</a>
</form>
<div class="table-wrap">
    <table><thead><tr><th>Reference</th><th>Complaint</th><?php if ($user->role === \CivicPortal\Domain\Enums\Role::Administrator): ?><th>Submitted by</th><?php endif; ?><th>Category</th><th>Status</th><th>Updated</th><th></th></tr></thead><tbody>
    <?php foreach ($listing['items'] as $item): ?><tr>
        <td class="reference-cell"><?= e($item['reference']) ?></td><td><a class="table-link" href="/complaints/<?= rawurlencode($item['reference']) ?>"><?= e($item['title']) ?></a><small><?= e($item['location']) ?></small></td>
        <?php if ($user->role === \CivicPortal\Domain\Enums\Role::Administrator): ?><td><?= e($item['submitter_name']) ?></td><?php endif; ?>
        <td><?= e($item['category']) ?></td><td><span class="status-badge <?= e(status_class($item['status'])) ?>"><?= e($item['status']) ?></span></td><td><?= e(substr((string) $item['updated_at'], 0, 16)) ?></td><td><a class="text-link" href="/complaints/<?= rawurlencode($item['reference']) ?>">View</a></td>
    </tr><?php endforeach; ?>
    <?php if ($listing['items'] === []): ?><tr><td class="empty-cell" colspan="<?= $user->role === \CivicPortal\Domain\Enums\Role::Administrator ? '7' : '6' ?>"><strong>No complaints found</strong><span>Try changing your search or filters.</span></td></tr><?php endif; ?>
    </tbody></table>
</div>
<?php if ($listing['pages'] > 1): ?><nav class="pagination" aria-label="Complaint pages">
    <?php if ($page > 1): ?><a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page - 1]))) ?>">← Previous</a><?php endif; ?>
    <span>Page <?= (int) $page ?> of <?= (int) $listing['pages'] ?></span>
    <?php if ($page < $listing['pages']): ?><a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $page + 1]))) ?>">Next →</a><?php endif; ?>
</nav><?php endif; ?>

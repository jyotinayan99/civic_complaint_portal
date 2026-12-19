<?php declare(strict_types=1); ?>
<section class="page-heading-row"><div><span class="eyebrow">YOUR ACCOUNT</span><h2>Notifications</h2><p class="muted">Assignment and complaint status updates.</p></div></section>
<section class="panel notification-list">
    <?php foreach ($items as $item): ?><article class="notification-item <?= $item['is_read'] ? '' : 'notification-unread' ?>"><span class="notification-mark"><?= portal_icon('bell') ?></span><div class="notification-copy"><p><?= e($item['message']) ?></p><time><?= e($item['created_at']) ?></time></div>
        <?php if ($item['reference']): ?><a class="text-link" href="/complaints/<?= rawurlencode($item['reference']) ?>">View complaint</a><?php endif; ?>
        <?php if (!$item['is_read']): ?><form method="post" action="/notifications/<?= (int) $item['id'] ?>/read"><input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><button class="text-button" type="submit">Mark read</button></form><?php else: ?><span class="read-label">Read</span><?php endif; ?>
    </article><?php endforeach; ?>
    <?php if ($items === []): ?><div class="empty-state"><span class="empty-symbol"><?= portal_icon('bell') ?></span><h3>You're all caught up</h3><p>New assignment and status updates will show here.</p></div><?php endif; ?>
</section>

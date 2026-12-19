<?php
declare(strict_types=1);

$role = $user?->role;
$isAssignedEngineer = $role === \CivicPortal\Domain\Enums\Role::Engineer;
?>
<?php if ($user !== null): ?><div class="detail-back"><a href="/complaints">← Back to complaints</a></div><?php endif; ?>
<?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
<section class="detail-heading"><div><span class="eyebrow"><?= e($complaint['reference']) ?> · <?= e($complaint['category']) ?></span><h2><?= e($complaint['title']) ?></h2><p class="muted">Submitted <?= e($complaint['created_at']) ?> · Updated <?= e($complaint['updated_at']) ?></p></div><span class="status-badge status-large <?= e(status_class($complaint['status'])) ?>"><?= e($complaint['status']) ?></span></section>
<div class="detail-grid">
    <div class="detail-main">
        <section class="panel detail-info"><div class="panel-heading"><div><span class="eyebrow">REPORT DETAILS</span><h3>What was reported</h3></div></div>
            <dl class="detail-fields"><div><dt>Location</dt><dd><?= e($complaint['location']) ?></dd></div><div><dt>Submitted by</dt><dd><?= e($complaint['submitter_name']) ?> <span class="muted">· <?= e($complaint['submitter_email']) ?></span></dd></div><div class="detail-description"><dt>Description</dt><dd><?= nl2br(e($complaint['description'])) ?></dd></div>
            <?php if ($complaint['engineer_name']): ?><div><dt>Assigned engineer</dt><dd><?= e($complaint['engineer_name']) ?></dd></div><?php endif; ?></dl>
            <?php if ($complaint['attachments'] !== []): ?><div class="attachment-list"><h4>Attachments</h4><?php foreach ($complaint['attachments'] as $attachment): ?><a class="attachment-link" href="/attachments/<?= (int) $attachment['id'] ?>" target="_blank" rel="noopener"><?= e($attachment['original_name']) ?><span><?= number_format((int) $attachment['size_bytes'] / 1024, 0) ?> KB · <?= e(strtoupper(pathinfo($attachment['original_name'], PATHINFO_EXTENSION))) ?></span></a><?php endforeach; ?></div><?php endif; ?>
        </section>
        <section class="panel timeline-panel"><div class="panel-heading"><div><span class="eyebrow">FULL HISTORY</span><h3>Updates & activity</h3></div></div>
            <?php if ($complaint['updates'] !== []): ?><ol class="timeline"><?php foreach ($complaint['updates'] as $update): ?><li><span class="timeline-marker"><?= portal_icon('check') ?></span><div class="timeline-content"><div class="timeline-title"><strong><?= e($update['new_status']) ?></strong><time><?= e($update['created_at']) ?></time></div><p><?= e($update['comment']) ?></p><small><?= e($update['actor_name'] ?: 'System') ?></small></div></li><?php endforeach; ?></ol><?php else: ?><p class="muted">No updates have been recorded.</p><?php endif; ?>
        </section>
    </div>
    <aside class="detail-actions">
        <section class="panel current-status"><span class="eyebrow">CURRENT STATUS</span><div><span class="status-badge <?= e(status_class($complaint['status'])) ?>"><?= e($complaint['status']) ?></span></div><p class="muted">The status and activity history are updated as work progresses.</p></section>
        <?php if ($role === \CivicPortal\Domain\Enums\Role::Administrator && in_array($complaint['status'], ['New', 'Assigned', 'In Progress'], true)): ?>
            <section class="panel"><span class="eyebrow">TEAM ASSIGNMENT</span><h3>Assign engineer</h3><form method="post" action="/complaints/<?= rawurlencode($complaint['reference']) ?>/assign" class="form-stack">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><label>Engineer<select name="engineer_id" required><option value="">Select an engineer</option><?php foreach ($engineers as $engineer): ?><option value="<?= (int) $engineer['id'] ?>" <?= (int) $complaint['engineer_id'] === (int) $engineer['id'] ? 'selected' : '' ?>><?= e($engineer['name']) ?></option><?php endforeach; ?></select></label>
                <button class="button button-primary button-full" type="submit"><?= $complaint['engineer_id'] ? 'Reassign complaint' : 'Assign complaint' ?></button>
            </form></section>
        <?php endif; ?>
        <?php if ($isAssignedEngineer && $complaint['status'] === 'Assigned'): ?>
            <section class="panel"><span class="eyebrow">YOUR NEXT STEP</span><h3>Start work</h3><form method="post" action="/complaints/<?= rawurlencode($complaint['reference']) ?>/transition" class="form-stack">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><input type="hidden" name="status" value="In Progress"><label>Starting note <span class="required">*</span><textarea name="comment" rows="3" required></textarea></label><button class="button button-primary button-full" type="submit">Accept & start work</button>
            </form></section>
        <?php elseif ($isAssignedEngineer && $complaint['status'] === 'In Progress'): ?>
            <section class="panel"><span class="eyebrow">WORK UPDATE</span><h3>Add progress note</h3><form method="post" action="/complaints/<?= rawurlencode($complaint['reference']) ?>/comment" class="form-stack">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><label>Update <span class="required">*</span><textarea name="comment" rows="3" maxlength="2000" required></textarea></label><button class="button button-outline button-full" type="submit">Add update</button>
            </form><div class="form-divider"><span>Complete work</span></div>
            <form method="post" action="/complaints/<?= rawurlencode($complaint['reference']) ?>/transition" class="form-stack" data-confirm="Submit this final status update?">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><label>Reason <span class="required">*</span><textarea name="comment" rows="3" required></textarea></label><div class="button-row"><button class="button button-accent" type="submit" name="status" value="Resolved">Resolve</button><button class="button button-danger" type="submit" name="status" value="Rejected">Reject</button></div>
            </form></section>
        <?php endif; ?>
        <?php if ($role === \CivicPortal\Domain\Enums\Role::Administrator && $complaint['status'] === 'Resolved'): ?>
            <section class="panel"><span class="eyebrow">ADMIN REVIEW</span><h3>Review resolution</h3>
                <form method="post" action="/complaints/<?= rawurlencode($complaint['reference']) ?>/transition" class="form-stack" data-confirm="Confirm this complaint status change?">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>"><label>Review note (required for further work, optional for closure)<textarea name="comment" rows="3" maxlength="2000" required></textarea></label><div class="button-row"><button class="button button-accent" type="submit" name="status" value="Closed" formnovalidate>Close complaint</button><button class="button button-outline" type="submit" name="status" value="In Progress">Request more work</button></div>
                </form>
            </section>
        <?php endif; ?>
    </aside>
</div>

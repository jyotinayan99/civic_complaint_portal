<?php declare(strict_types=1); ?>
<section class="content-narrow">
    <div class="intro-block"><span class="eyebrow eyebrow-accent">REPORT A LOCAL ISSUE</span><h2>Tell us what needs attention</h2><p class="muted">Include a clear location and details so the right team can respond.</p></div>
    <?php if ($errors !== []): ?><div class="alert alert-error" role="alert"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" action="/complaints/new" enctype="multipart/form-data" class="panel form-stack">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <label>Complaint title <span class="required">*</span><input name="title" maxlength="150" required><?= field_error($errors, 'title') ?></label>
        <label>Category <span class="required">*</span><select name="category" required><option value="">Select a category</option><?php foreach ($categories as $category): ?><option value="<?= e($category) ?>"><?= e($category) ?></option><?php endforeach; ?></select><?= field_error($errors, 'category') ?></label>
        <label>Location <span class="required">*</span><input name="location" maxlength="250" placeholder="Street, landmark or area" required><?= field_error($errors, 'location') ?></label>
        <label>What happened? <span class="required">*</span><textarea name="description" rows="6" maxlength="10000" required></textarea><?= field_error($errors, 'description') ?></label>
        <?php if (!$currentUser): ?>
            <div class="form-divider"><span>Your contact details</span></div>
            <label>Your name <span class="required">*</span><input name="submitter_name" maxlength="100" required><?= field_error($errors, 'submitter_name') ?></label>
            <label>Email address <span class="required">*</span><input name="submitter_email" type="email" required><?= field_error($errors, 'submitter_email') ?></label>
            <label>Phone number <span class="field-hint">Optional</span><input name="submitter_phone" type="tel" maxlength="40"><?= field_error($errors, 'submitter_phone') ?></label>
        <?php else: ?>
            <p class="form-note">Submitted as <?= e($currentUser->name) ?> · <?= e($currentUser->email) ?></p>
        <?php endif; ?>
        <label>Attachment <span class="field-hint">Optional · JPG, PNG or PDF · up to 5 MB</span><input name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"></label>
        <button class="button button-accent" type="submit">Submit complaint <?= portal_icon('arrow') ?></button>
    </form>
</section>

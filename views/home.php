<?php declare(strict_types=1); ?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow eyebrow-accent">YOUR VOICE. YOUR COMMUNITY.</span>
        <h2>Make your neighbourhood <span>better.</span></h2>
        <p>Report local service issues and follow progress from submission to resolution. Your community, connected to the people who can help.</p>
        <div class="button-row">
            <a class="button button-accent" href="/complaints/new">Report a complaint <?= portal_icon('arrow') ?></a>
            <a class="button button-outline" href="/track">Track a complaint</a>
        </div>
        <p class="hero-note">No account needed to report an issue.</p>
    </div>
    <div class="hero-card" aria-label="How complaints are managed">
        <div class="hero-card-top"><span class="live-dot"></span> COMMUNITY SERVICE REQUEST</div>
        <div class="hero-card-icon"><?= portal_icon('pin') ?></div>
        <strong>Every report moves your community forward.</strong>
        <div class="hero-progress"><span></span></div>
        <div class="hero-card-bottom"><span>Received</span><span>Assigned</span><span>Resolved</span></div>
    </div>
</section>
<section class="section-wrap">
    <div class="section-heading"><div><span class="eyebrow">WHAT CAN WE HELP WITH?</span><h2>Report local service issues</h2></div><p>Choose the category that best matches the issue.</p></div>
    <div class="category-grid">
        <?php foreach (['Roads', 'Water Supply', 'Sanitation', 'Electricity', 'Street Lighting', 'Drainage', 'Other'] as $index => $category): ?>
            <a class="category-card" href="/complaints/new"><span class="category-number">0<?= $index + 1 ?></span><strong><?= e($category) ?></strong><span class="category-arrow"><?= portal_icon('arrow') ?></span></a>
        <?php endforeach; ?>
    </div>
</section>
<section class="steps-section">
    <div class="section-heading"><div><span class="eyebrow">A CLEAR PATH TO RESOLUTION</span><h2>Three steps. Real progress.</h2></div></div>
    <div class="steps-grid">
        <article class="step-card"><span class="step-number">01</span><h3>Tell us what happened</h3><p>Share the issue, its location and an optional photo or document.</p></article>
        <article class="step-card"><span class="step-number">02</span><h3>We assign the right team</h3><p>Your report is reviewed and routed to an engineer who can help.</p></article>
        <article class="step-card"><span class="step-number">03</span><h3>Follow every update</h3><p>Track progress through a clear timeline until the issue is resolved.</p></article>
    </div>
</section>
<section class="cta-strip"><div><span class="eyebrow eyebrow-light">LET'S IMPROVE THINGS TOGETHER</span><h2>Something needs attention?</h2></div><a class="button button-white" href="/complaints/new">Start a report <?= portal_icon('arrow') ?></a></section>

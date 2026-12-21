<?php use HorseLane\Support\Html as H; ?>
<?= $this->render('layouts/head', ['title' => $data['context']]) ?>
<?= $this->render('components/topbar', ['context' => $data['context'], 'mobileTarget' => 'portal-sidebar', 'brandHref' => '/index.php/preview']) ?>
<div class="hl-shell hl-portal-shell">
<aside class="offcanvas-lg offcanvas-start hl-sidebar" tabindex="-1" id="portal-sidebar" aria-labelledby="portal-nav-title"><div class="offcanvas-header"><h2 class="h5" id="portal-nav-title"><?= H::escape($data['context']) ?></h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#portal-sidebar" aria-label="Close navigation"></button></div><div class="offcanvas-body d-flex flex-column">
    <div class="hl-preview-identity"><span class="hl-monogram"><?php if ($surface === 'admin'): ?><img src="/assets/branding/monogram.svg" width="28" height="24" alt=""><?php else: ?><?= $surface === 'my' ? 'AE' : 'OM' ?><?php endif; ?></span><div><strong><?= $surface === 'my' ? 'Alex Example' : ($surface === 'admin' ? 'Operator workspace' : 'Oak & Meadow') ?></strong><small>Fictional layout preview</small></div></div>
    <nav class="nav flex-column hl-section-nav" aria-label="Preview sections"><?php foreach ($data['nav'] as [$icon, $label, $anchor]): ?><a class="nav-link" href="#<?= H::escape($anchor) ?>"><?= $components->icon($icon) ?><?= H::escape($label) ?></a><?php endforeach; ?></nav>
    <div class="hl-sidebar-note mt-auto"><?= $components->icon('flower1') ?><p>One shared foundation.</p><small>No sign-in, private records or business actions are available in this preview.</small></div>
</div></aside>
<main id="main" class="hl-workspace"><div class="hl-page-width"><div class="hl-breadcrumb"><span>HorseLane</span><span aria-hidden="true">/</span><span><?= H::escape($data['context']) ?></span></div><section id="overview" class="hl-portal-intro"><p class="hl-eyebrow"><?= H::escape($data['eyebrow']) ?></p><h1 class="<?= $surface === 'book' ? 'hl-editorial-heading' : '' ?>"><?= H::escape($data['title']) ?></h1><p class="hl-muted"><?= H::escape($data['intro']) ?></p></section>
<div class="hl-reference-notice mb-4"><?= $components->icon('info-circle') ?><span>Fictional layout preview. No account session, organisation access, booking or payment is created. <a href="<?= H::escape($referenceUrl) ?>">Design reference</a></span></div>
<?= $this->render('portals/' . $surface, compact('components')) ?>
<footer class="hl-reference-footer"><?= $this->render('components/brand', ['small' => true, 'responsive' => false]) ?><span>Country Estate · Local fictional preview</span><a href="#main">Back to top <?= $components->icon('arrow-up') ?></a></footer>
</div></main></div></body></html>

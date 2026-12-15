<?php use HorseLane\Support\Html as H; ?>
<header class="hl-topbar">
    <div class="d-flex align-items-center gap-3"><button class="btn hl-menu-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#<?= H::escape($mobileTarget) ?>" aria-controls="<?= H::escape($mobileTarget) ?>" aria-label="Open navigation"><i class="bi bi-list" aria-hidden="true"></i></button><a href="<?= H::escape($brandHref) ?>" class="hl-wordmark">HorseLane<span class="hl-brand-dot" aria-hidden="true">.</span></a><span class="hl-header-divider d-none d-sm-block"></span><span class="hl-header-context d-none d-sm-block"><?= H::escape($context) ?></span></div>
    <span class="hl-header-tag"><i class="bi bi-shield-check" aria-hidden="true"></i><span class="d-none d-sm-inline">Local development</span><span class="d-sm-none">Local</span></span>
</header>

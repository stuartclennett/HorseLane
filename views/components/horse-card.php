<?php use HorseLane\Support\Html as H; $headingTag=($headingLevel??3)===2?'h2':'h3'; ?>
<article class="col-md-6"><div class="hl-horse-card position-relative">
<div class="hl-horse-card-image"><?php if(!empty($photoUrl)): ?><img src="<?= H::escape($photoUrl) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><div class="hl-photo-placeholder" role="img" aria-label="No horse photograph available"><i class="bi bi-camera" aria-hidden="true"></i><span>No photo yet</span></div><?php endif; ?></div>
<div class="card-body"><<?= $headingTag ?> class="h4"><?php if(!empty($href)): ?><a class="hl-record-primary" href="<?= H::escape($href) ?>" aria-label="<?= H::escape('View '.$name.'’s profile') ?>"><?= H::escape($name) ?></a><?php else: ?><?= H::escape($name) ?><?php endif; ?></<?= $headingTag ?>>
<?php if(!empty($registeredName)): ?><p class="small mb-2"><span class="hl-muted">Registered name:</span> <?= H::escape($registeredName) ?></p><?php endif; ?>
<?php if(!empty($summary)): ?><p class="small mb-2"><?= H::escape($summary) ?></p><?php endif; ?>
<?php if(!empty($relationships)): ?><dl class="mb-2"><?php foreach($relationships as $relationship): ?><dt><?= H::escape($relationship['type']) ?></dt><dd class="hl-card-relationship"><?= $this->render('components/record-link',$relationship) ?></dd><?php endforeach; ?></dl><?php endif; ?>
</div></div></article>

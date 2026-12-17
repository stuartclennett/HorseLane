<?php use HorseLane\Support\Html as H; $headingTag=($headingLevel??3)===2?'h2':'h3'; ?>
<article class="col-sm-6 col-xl-4">
<div class="card hl-panel h-100 overflow-hidden">
<?php if(!empty($photoUrl)): ?><div class="ratio ratio-4x3 bg-body-secondary"><img src="<?= H::escape($photoUrl) ?>" class="object-fit-cover" alt="<?= H::escape($name) ?>" loading="lazy"></div><?php else: ?><div class="ratio ratio-4x3 bg-body-secondary" role="img" aria-label="No horse photograph available"><div class="d-flex flex-column align-items-center justify-content-center gap-2"><i class="bi bi-image fs-1" aria-hidden="true"></i><span>No horse photograph</span></div></div><?php endif; ?>
<div class="card-body"><<?= $headingTag ?> class="h4"><?= $this->render('components/record-link',['label'=>$name,'href'=>$href]) ?></<?= $headingTag ?>>
<?php if(!empty($registeredName)): ?><p class="small mb-2"><span class="hl-muted">Registered name:</span> <?= H::escape($registeredName) ?></p><?php endif; ?>
<?php if(!empty($summary)): ?><p><?= H::escape($summary) ?></p><?php endif; ?>
<?php if(!empty($relationships)): ?><dl class="mb-0"><?php foreach($relationships as $relationship): ?><dt><?= H::escape($relationship['type']) ?></dt><dd><?= $this->render('components/record-link',$relationship) ?></dd><?php endforeach; ?></dl><?php endif; ?>
</div></div></article>

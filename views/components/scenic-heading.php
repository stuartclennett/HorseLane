<?php
use HorseLane\Support\Html as H;
use HorseLane\View\Experience as X;
$headingTag=($headingLevel??1)===1?'h1':'h2';$scene=$scene??null;$picture=$scene!==null?X::scene($scene,$at??null):null;
?>
<section class="hl-scene-heading<?= $scene!==null?' hl-scenic':'' ?><?= !empty($deep)?' hl-scene-deep':'' ?><?= !empty($compact)?' hl-editor-banner':'' ?><?= !empty($portrait)?' hl-horse-banner':'' ?>"<?= $scene!==null?' data-scene="'.H::escape($scene).'" data-season="'.X::season($at??null).'"':'' ?>>
<?php if($picture): ?><img class="hl-scene-art" src="<?= H::escape($picture) ?>" alt="" aria-hidden="true" decoding="async" fetchpriority="high"><?php endif; ?>
<div class="hl-scene-copy"><?php if(!empty($eyebrow)): ?><p class="hl-eyebrow"><?= H::escape($eyebrow) ?></p><?php endif; ?><div class="d-flex flex-wrap align-items-center gap-3"><<?= $headingTag ?>><?= H::escape($title) ?></<?= $headingTag ?>><?php foreach($titleActions??[] as $action): ?><a class="btn btn-outline-primary" href="<?= H::escape($action['href']) ?>"><?= H::escape($action['label']) ?></a><?php endforeach; ?></div>
<?php if(!empty($summary)): ?><p class="hl-scene-summary"><?= H::escape($summary) ?></p><?php endif; ?>
<?php if(!empty($actions)): ?><div class="hl-scene-actions"><?php foreach($actions as $action): ?><a class="btn <?= $scene!==null?'btn-light':'btn-outline-primary' ?>" href="<?= H::escape($action['href']) ?>"><?= H::escape($action['label']) ?><i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endforeach; ?></div><?php endif; ?></div>
<?php if(!empty($portrait)): ?><div class="hl-horse-portrait"><?php if(!empty($portrait['src'])): ?><a href="<?= H::escape($portrait['src']) ?>" data-photo-view aria-label="<?= H::escape('Enlarge photograph of '.$portrait['name']) ?>"><img src="<?= H::escape($portrait['src']) ?>" alt="<?= H::escape($portrait['name']) ?>" decoding="async"></a><?php else: ?><div class="hl-photo-placeholder"><i class="bi bi-camera" aria-hidden="true"></i><span>No photo yet</span></div><?php endif; ?><?php if(!empty($portrait['edit'])): ?><a class="hl-photo-action" href="<?= H::escape($portrait['edit']) ?>"><?= empty($portrait['src'])?'Add photo':'Change photo' ?></a><?php endif; ?></div><?php endif; ?>
</section>

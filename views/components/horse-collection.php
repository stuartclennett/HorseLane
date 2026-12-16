<?php use HorseLane\Support\Html as H; ?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3"><h2><?= H::escape($title) ?></h2><?php if(($addHref??null)!==null): ?><a class="btn btn-primary" href="<?= H::escape($addHref) ?>"><?= H::escape($addLabel??'Add horse') ?></a><?php endif; ?></div>
<?php if(!$cards): ?><p class="hl-panel p-3"><?= H::escape($empty) ?></p><?php else: ?><div class="row g-3"><?php foreach($cards as $card){echo $this->render('components/horse-card',$card);} ?></div><?php endif; ?>

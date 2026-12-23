<?php use HorseLane\Support\Html as H; ?>
<section class="hl-panel hl-collection-empty"><h2><?= H::escape($title) ?></h2><p><?= H::escape($message) ?></p><?php if(!empty($action)): ?><a class="btn btn-outline-primary" href="<?= H::escape($action['href']) ?>"><?= H::escape($action['label']) ?></a><?php endif; ?></section>

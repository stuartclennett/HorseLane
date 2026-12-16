<?php use HorseLane\Support\Html as H; ?>
<section class="hl-panel p-3 mb-3"><?php if(!empty($title)): ?><h3 class="h5"><?= H::escape($title) ?></h3><?php endif; ?><dl class="row mb-0"><?php foreach($fields as $field): ?><dt class="col-sm-4"><?= H::escape($field['type']) ?></dt><dd class="col-sm-8"><?= $this->render('components/record-link',$field) ?></dd><?php endforeach; ?></dl></section>

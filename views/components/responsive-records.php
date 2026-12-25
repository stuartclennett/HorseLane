<?php
use HorseLane\Support\Html as H;
// Columns are explicit. Navigation belongs to the identifying cell; operation columns are optional.
$size=static fn($column)=>in_array($column['size']??'content',['content','primary','detail','compact','number','date'],true)?($column['size']??'content'):'content';
?>
<div class="hl-record-collection"><table class="table hl-responsive-records" role="table">
<caption class="visually-hidden"><?= H::escape($caption) ?></caption>
<thead role="rowgroup"><tr role="row"><?php foreach($columns as $column): ?><th scope="col" role="columnheader" class="hl-col-<?= $size($column) ?>"><?= H::escape($column['label']) ?></th><?php endforeach; ?></tr></thead>
<tbody role="rowgroup"><?php foreach($rows as $record): ?><tr role="row"><?php foreach($columns as $column):$primary=$column['primary']??false;$tag=$primary?'th':'td'; ?>
<<?= $tag ?><?= $primary?' scope="row"':'' ?> role="<?= $primary?'rowheader':'cell' ?>" class="hl-record-<?= H::escape($column['key']) ?> hl-col-<?= $size($column) ?><?= $primary?' hl-record-identity':'' ?>">
<?php if($column['label']!==''): ?><span class="hl-mobile-record-label" aria-hidden="true"><?= H::escape($column['label']) ?></span><?php endif; ?><?= $record[$column['key']] ?>
</<?= $tag ?>><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>

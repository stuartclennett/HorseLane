<?php
use HorseLane\Support\Html as H;
$careUrl='/index.php/account/care?'.http_build_query(array_filter(['organisation'=>$organisation??null,'location'=>$location??null,'horse'=>$horse],static fn($v)=>$v!==null));
?>
<section class="hl-panel p-3 my-3"><h2 class="h4">Health &amp; care</h2><p>Care history, original documents, due requirements and appointments. Access follows your current horse permissions.</p><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="<?= H::escape($careUrl.'&section=history') ?>">Care history</a><?php if($canRecord??true): ?><a class="btn btn-primary" href="<?= H::escape($careUrl.'&section=history&kind=record&view=new') ?>">Record care</a><a class="btn btn-outline-primary" href="<?= H::escape($careUrl.'&section=appointments&kind=appointment&view=new') ?>">Arrange appointment</a><?php endif; ?><a class="btn btn-outline-secondary" href="<?= H::escape($careUrl.'&section=documents') ?>">Documents</a></div></section>

<?php
use HorseLane\Support\Html as H;
foreach($providers??[] as $provider): if($provider['role']!=='vet'){continue;}
?>
<section class="hl-panel border border-2 p-3 my-3" aria-label="Veterinary and emergency telephone numbers">
<h2 class="h4">Veterinary practice: <?php if($provider['can_open']??false): ?><a href="<?= H::escape('/index.php/account/records?'.http_build_query(array_filter(['kind'=>'provider','organisation'=>$organisation??null,'view'=>'detail','id'=>$provider['id']]))) ?>"><?= H::escape($provider['name']) ?></a><?php else: ?><?= H::escape($provider['name']) ?><?php endif; ?></h2>
<p class="mb-1"><strong>Telephone:</strong> <?= H::escape($provider['telephone']?:'Not recorded') ?></p>
<p class="mb-0"><strong>Emergency telephone:</strong> <?= H::escape($provider['emergency_telephone']?:'Not recorded') ?></p>
</section>
<?php endforeach; ?>

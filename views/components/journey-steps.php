<?php use HorseLane\Support\Html as H;
$current=\HorseLane\View\PublicJourney::step($mode);$labels=($eventJourney??false)?['Choose classes or sessions','Your details','Review and confirm','Manage your entry']:['Choose a time','Your details','Review and confirm','Manage your booking']; ?>
<ol class="hl-journey" aria-label="<?= ($eventJourney??false)?'Entry progress':'Booking progress' ?>"><?php foreach($labels as $n=>$label): ?><li<?= $current===$n+1?' aria-current="step"':'' ?>><span aria-hidden="true"><?= $n+1 ?></span><?= H::escape($label) ?></li><?php endforeach; ?></ol>

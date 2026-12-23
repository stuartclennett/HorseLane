<?php
use HorseLane\Support\Html as H;
$states=['pending'=>['Awaiting approval','warning','clock'],'confirmed'=>['Confirmed','success','check-circle'],'scheduled'=>['Booked','success','check-circle'],'planned'=>['Planned','success','calendar-check'],'due'=>['Due','warning','clock'],'overdue'=>['Overdue','danger','exclamation-circle'],'completed'=>['Completed','success','check-circle'],'cancelled'=>['Cancelled','neutral','x-circle'],'declined'=>['Declined','neutral','x-circle'],'expired'=>['Expired','neutral','clock-history'],'linked'=>['Account linked','success','person-check'],'unlinked'=>['No account required','neutral','person'],'historical'=>['Previous account link','neutral','person']];
[$caption,$tone,$icon]=$states[$status]??[$label??ucfirst(str_replace('_',' ',$status)),'neutral','info-circle'];$caption=$label??$caption;
?><span class="hl-status hl-status-<?= $tone ?>"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i> <?= H::escape($caption) ?></span>

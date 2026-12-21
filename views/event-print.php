<?php use HorseLane\Support\{Html as H,Format as P};$event=$detail['event']; ?>
<?= $this->render('layouts/head',['title'=>$event['title'].' — '.($detail['print_view']??'Running order')]) ?>
<main id="main" class="hl-event-print container-fluid p-3 p-md-4">
<?= $this->render('components/brand',['small'=>true,'responsive'=>false]) ?>
<h1 class="h3 mt-3"><?= H::escape($event['title']) ?></h1><p><?= H::escape($event['venue_name'].' · '.P::dateTime($event['starts_at'],$event['timezone'])) ?></p>
<p class="d-print-none"><a href="<?= H::escape($return) ?>">Return to event</a> · Use your browser’s Print action. Private organiser copy — keep participant details private.</p>
<p><strong><?= H::escape($detail['print_view']??'Running order') ?></strong> · <?= H::escape($detail['filter_label']??'All classes') ?></p><table class="table table-sm"><thead><tr><th>Class</th><th>Position / start</th><th>Horse</th><th>Registered name</th><th>Rider</th><th>Status</th><th>Result</th></tr></thead><tbody>
<?php foreach($detail['entries'] as $x): ?><tr><td class="text-break"><?= H::escape($x['item_name']) ?></td><td><?= $x['position']?(int)$x['position']:'—' ?><br><?= H::escape($x['start_at']?P::dateTime($x['start_at'],$event['timezone']):'') ?></td><td class="text-break"><?= H::escape($x['horse_name']) ?></td><td class="text-break"><?= H::escape($x['registered_name']) ?></td><td class="text-break"><?= H::escape($x['rider_name']) ?></td><td><?= H::escape($x['status']) ?></td><td class="text-break"><?= H::escape(implode(' · ',array_filter(json_decode($x['result_json'],true)??[]))) ?></td></tr><?php endforeach; ?>
</tbody></table><p class="small">Private organiser copy · Manually recorded results · This list does not confirm payment.</p>
</main></body></html>

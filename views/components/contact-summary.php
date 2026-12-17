<?php
use HorseLane\Support\Html as H;
use HorseLane\Records\RecordFields;
$profile=$contact['profile']??[];
?>
<section class="hl-panel p-3 mb-4" aria-label="Current personal contact details">
<h2 class="h4"><?= H::escape($contact['name']) ?></h2>
<p class="form-text">Read-only personal information. The customer maintains their own details in My profile.</p>
<dl><?php foreach(['telephone'=>'Telephone','email'=>'Contact email','address_line1'=>'Address','address_line2'=>'','address_line3'=>'','town'=>'Town / city','county'=>'County','postcode'=>'Postcode','country'=>'Country'] as $key=>$caption): if(empty($profile[$key])){continue;} ?><dt><?= H::escape($caption) ?></dt><dd class="text-break"><?= H::escape($profile[$key]) ?></dd><?php endforeach; ?></dl>
<?php foreach($profile['methods']??[] as $method): ?><p class="text-break"><strong><?= H::escape($method['label']?:'Contact') ?>:</strong> <?= H::escape($method['value']) ?></p><?php endforeach; ?>
<?php foreach($profile['addresses']??[] as $address): ?><p class="text-break"><strong><?= H::escape($address['label']?:'Additional address') ?>:</strong> <?= H::escape(implode(', ',array_filter(array_intersect_key($address,array_flip(['line1','line2','line3','town','county','postcode','country']))))) ?></p><?php endforeach; ?>
<?php foreach($profile['emergency']??[] as $entry): $entry=RecordFields::relationshipEntry($entry); ?><p class="text-break"><strong><?= ($entry['next_of_kin']??'')==='1'?'Next of kin':'Emergency contact' ?>: <?= H::escape($entry['name']) ?></strong> · <?= H::escape($entry['relationship'].($entry['relationship']==='Other'?' — '.($entry['relationship_description']??''):'').' · '.$entry['telephone']) ?><?= !empty($entry['additional_telephone'])?' · '.H::escape($entry['additional_telephone']):'' ?><?= !empty($entry['email'])?' · '.H::escape($entry['email']):'' ?></p><?php endforeach; ?>
</section>

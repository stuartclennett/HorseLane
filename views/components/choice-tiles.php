<?php
use HorseLane\Support\Html as H;
$value=(string)($value??'');$fieldErrors=$fieldErrors??[];
?>
<fieldset class="hl-choice-field<?= isset($fieldErrors[$name])?' is-invalid':'' ?>"><legend><?= H::escape($legend) ?></legend><div class="hl-choice-tiles <?= H::escape($class??'') ?>">
<?php foreach($choices as $index=>$choice):$control=$index===0?$id:$id.'-'.$index; ?><label class="hl-choice-tile" for="<?= H::escape($control) ?>"><input type="radio" id="<?= H::escape($control) ?>" name="<?= H::escape($name) ?>" value="<?= H::escape($choice['value']) ?>"<?= $value===(string)$choice['value']?' checked':'' ?><?= !empty($required)?' required':'' ?><?= \HorseLane\View\FieldFeedback::attributes($fieldErrors,$name,$id) ?>>
<?php if(!empty($choice['photo'])): ?><img class="hl-choice-photo" src="<?= H::escape($choice['photo']) ?>" alt="" loading="lazy"><?php elseif(!empty($choice['horse'])): ?><i class="bi bi-heart hl-choice-horse" aria-hidden="true"></i><?php endif; ?>
<?php if(isset($choice['activity'])): ?><?= $this->render('components/activity-icon',['activity'=>$choice['activity']]) ?><?php endif; ?><span><?= H::escape($choice['label']) ?></span></label><?php endforeach; ?></div>
<?= \HorseLane\View\FieldFeedback::message($fieldErrors,$name,$id) ?></fieldset>

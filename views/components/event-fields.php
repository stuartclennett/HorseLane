<?php
use HorseLane\Support\Html as H;
use HorseLane\View\FieldFeedback as Feedback;
foreach($fields as $key=>$spec):[$label,$type]=$spec;$required=$spec[2]??false;$options=$spec[3]??[];$value=$values[$key]??'';$fid='event-'.$key;$invalid=isset($fieldErrors[$key])?' is-invalid':'';
?>
<div class="mb-3"<?= in_array($key,['new_name','new_email','contact_name','contact_email','confirm_contact_email','mobile_phone','other_phone','contact_address','contact_postcode'],true)?' data-new-member-field':'' ?>>
<?php if($type==='checkbox'): ?><div class="form-check"><input class="form-check-input<?= $invalid ?>" type="checkbox" name="<?= H::escape($key) ?>" id="<?= $fid ?>" value="1"<?= (string)$value==='1'?' checked':'' ?><?= Feedback::attributes($fieldErrors,$key,$fid) ?>><label class="form-check-label" for="<?= $fid ?>"><?= H::escape($label) ?></label></div>
<?php elseif($type==='multiple'): ?><fieldset<?= Feedback::attributes($fieldErrors,$key,$fid) ?> id="<?= $fid ?>"><legend class="fs-6"><?= H::escape($label) ?></legend><div class="d-flex flex-wrap gap-3"><?php foreach($options as $k=>$text): ?><div class="form-check"><input class="form-check-input<?= $invalid ?>" type="checkbox" id="<?= $fid ?>-<?= H::escape($k) ?>" name="<?= H::escape($key) ?>[]" value="<?= H::escape($k) ?>"<?= is_array($value)&&in_array((string)$k,array_map('strval',$value),true)?' checked':'' ?>><label class="form-check-label" for="<?= $fid ?>-<?= H::escape($k) ?>"><?= H::escape($text) ?></label></div><?php endforeach; ?></div></fieldset>
<?php else: ?><label class="form-label" for="<?= $fid ?>"><?= H::escape($label) ?><?= $required?' (required)':'' ?></label>
<?php if($type==='select'): ?><select id="<?= $fid ?>" name="<?= H::escape($key) ?>" class="form-select<?= $invalid ?>"<?= $required?' required':'' ?><?= Feedback::attributes($fieldErrors,$key,$fid) ?>><option value="">Choose / none</option><?php foreach($options as $k=>$text): ?><option value="<?= H::escape($k) ?>"<?= (string)$value===(string)$k?' selected':'' ?>><?= H::escape($text) ?></option><?php endforeach; ?></select>
<?php elseif($type==='textarea'): ?><textarea id="<?= $fid ?>" name="<?= H::escape($key) ?>" class="form-control<?= $invalid ?>" rows="4" maxlength="4000"<?= $required?' required':'' ?><?= Feedback::attributes($fieldErrors,$key,$fid) ?>><?= H::escape($value) ?></textarea>
<?php else: ?><input id="<?= $fid ?>" name="<?= H::escape($key) ?>" type="<?= H::escape($type) ?>" class="form-control<?= $invalid ?>" value="<?= H::escape($value) ?>"<?= $required?' required':'' ?><?= Feedback::attributes($fieldErrors,$key,$fid) ?>><?php endif; ?>
<?php endif; ?><?= Feedback::message($fieldErrors,$key,$fid) ?></div>
<?php endforeach; ?>

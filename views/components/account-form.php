<?php use HorseLane\Support\Html as H; ?>
<form action="/index.php/account/<?= H::escape($target) ?>" method="post" data-workflow-form class="hl-panel hl-workflow-form mb-4" id="form-<?= H::escape($formId) ?>" novalidate>
<fieldset><legend class="<?= ($hideLegend??false)?'visually-hidden':'h5' ?>"><?= H::escape($legend) ?></legend>
<input type="hidden" name="_csrf" value="<?= H::escape($csrf) ?>">
<?php foreach($hidden as $key=>$value): ?><input type="hidden" name="<?= H::escape($key) ?>" value="<?= H::escape($value) ?>"><?php endforeach; ?>
<?php foreach($fields as $key=>$field): $type=$field['type']??'text';$id='form-'.$formId.'-'.$key;$invalid=$active?($fieldErrors[$key]??null):null;$required=$field['required']??true; ?>
<div class="mb-3">
<?php if($type==='checkbox'): ?>
<div class="form-check"><input class="form-check-input<?= $invalid?' is-invalid':'' ?>" type="checkbox" id="<?= H::escape($id) ?>" name="<?= H::escape($key) ?>" value="1"<?= ($field['checked']??false)?' checked':'' ?><?= $required?' required':'' ?><?= $invalid?' aria-invalid="true"':'' ?> aria-describedby="<?= H::escape($id) ?>-help<?= $invalid?' '.H::escape($id).'-error':'' ?>"><label class="form-check-label" for="<?= H::escape($id) ?>"><?= H::escape($field['label']) ?></label></div>
<?php else: ?>
<label class="form-label" for="<?= H::escape($id) ?>"><?= H::escape($field['label']) ?><?= $required?' <span class="hl-muted">(required)</span>':'' ?></label>
<?php if($type==='select'): ?>
<select class="form-select<?= $invalid?' is-invalid':'' ?>" id="<?= H::escape($id) ?>" name="<?= H::escape($key) ?>"<?= $required?' required':'' ?> aria-describedby="<?= H::escape($id) ?>-help<?= $invalid?' '.H::escape($id).'-error':'' ?>"<?= $invalid?' aria-invalid="true"':'' ?>><?php foreach($field['options'] as $value=>$label): ?><option value="<?= H::escape($value) ?>"<?= isset($field['value'])&&(string)$field['value']===(string)$value?' selected':'' ?>><?= H::escape($label) ?></option><?php endforeach; ?></select>
<?php elseif($type==='textarea'): ?>
<textarea class="form-control<?= $invalid?' is-invalid':'' ?>" rows="3" id="<?= H::escape($id) ?>" name="<?= H::escape($key) ?>"<?= $required?' required':'' ?><?= $invalid?' aria-invalid="true"':'' ?> aria-describedby="<?= H::escape($id) ?>-help<?= $invalid?' '.H::escape($id).'-error':'' ?>"><?= H::escape($field['value']??'') ?></textarea>
<?php else: ?>
<input class="form-control<?= $invalid?' is-invalid':'' ?>" type="<?= H::escape($type) ?>" id="<?= H::escape($id) ?>" name="<?= H::escape($key) ?>"<?= $required?' required':'' ?><?= $type==='password'?' maxlength="512"':'' ?><?= isset($field['value'])&&$type!=='password'?' value="'.H::escape($field['value']).'"':'' ?><?= isset($field['autocomplete'])?' autocomplete="'.H::escape($field['autocomplete']).'"':'' ?><?= $invalid?' aria-invalid="true"':'' ?> aria-describedby="<?= H::escape($id) ?>-help<?= $invalid?' '.H::escape($id).'-error':'' ?>">
<?php endif; ?>
<?php endif; ?>
<div class="form-text" id="<?= H::escape($id) ?>-help"><?= H::escape($field['help']??($required?'Required.':'Optional.')) ?></div>
<?php if($invalid): ?><div class="invalid-feedback d-block" id="<?= H::escape($id) ?>-error"><?= H::escape($invalid) ?></div><?php endif; ?>
</div>
<?php endforeach; ?><div class="hl-form-actions d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit"><?= H::escape($button??'Save') ?></button><?php if(($cancelHref??null)!==null): ?><a class="btn btn-outline-secondary" href="<?= H::escape($cancelHref) ?>">Cancel</a><?php endif; ?></div>
</fieldset></form>

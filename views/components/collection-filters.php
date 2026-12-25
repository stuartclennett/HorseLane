<?php
use HorseLane\Support\Html as H;
use HorseLane\View\{CollectionFilters as Q,FieldFeedback};
$state=$state??[];$fields=$fields??[];$primary=$primary??[];$fixed=$fixed??[];$defaults=$defaults??[];$fieldErrors=$fieldErrors??[];
if(!$primary&&count($fields)===1){$primary=$fields;$fields=[];}
$chips=Q::chips(array_values(array_filter([...$primary,...$fields],static fn($f)=>$f['name']!=='q')),$state);
$base=array_replace($fixed,$state);$clear=$base;foreach([...$primary,...$fields] as $f){if($f['name']!=='q'&&($f['clearable']??true)){$clear[$f['name']]=$f['default']??null;}}unset($clear['page']);
$reset=array_replace($fixed,$defaults);
$control=static function($f)use($id,$state,$fieldErrors){$key=$f['name'];$value=$state[$key]??$f['default']??'';$controlId=$id.'-'.$key;$invalid=isset($fieldErrors[$key]);?>
<div class="hl-filter-control"><label class="form-label" for="<?= H::escape($controlId) ?>"><?= H::escape($f['label']) ?></label>
<?php if(isset($f['options'])): ?><select class="form-select<?= $invalid?' is-invalid':'' ?>" id="<?= H::escape($controlId) ?>" name="<?= H::escape($key) ?>"<?= FieldFeedback::attributes($fieldErrors,$key,$controlId) ?>><?php foreach($f['options'] as $v=>$label): ?><option value="<?= H::escape($v) ?>"<?= (string)$v===(string)$value?' selected':'' ?>><?= H::escape($label) ?></option><?php endforeach; ?></select><p class="form-text hl-filter-selected" data-selected-value aria-hidden="true"<?= mb_strlen((string)($f['options'][$value]??''))<=36?' hidden':'' ?>><?= H::escape($f['options'][$value]??'') ?></p>
<?php else: ?><input class="form-control<?= $invalid?' is-invalid':'' ?>" type="<?= H::escape($f['type']??'text') ?>" name="<?= H::escape($key) ?>" id="<?= H::escape($controlId) ?>" value="<?= H::escape($value) ?>" maxlength="400"<?= ($f['type']??'')==='search'?' data-clear-search':'' ?><?= isset($f['placeholder'])?' placeholder="'.H::escape($f['placeholder']).'"':'' ?><?= FieldFeedback::attributes($fieldErrors,$key,$controlId) ?>><?php endif; ?><?= FieldFeedback::message($fieldErrors,$key,$controlId) ?></div>
<?php }; ?>
<form method="get" action="<?= H::escape($path) ?>" class="hl-collection-filters" data-collection-filters id="<?= H::escape($id) ?>" data-field-errors="<?= H::escape(json_encode($fieldErrors,JSON_THROW_ON_ERROR)) ?>">
<?php foreach($fixed as $key=>$value):if($value===null||$value===''){continue;} ?><input type="hidden" name="<?= H::escape($key) ?>" value="<?= H::escape($value) ?>"><?php endforeach; ?>
<div class="hl-filter-toolbar"><div class="hl-primary-filters"><?php foreach($primary as $f){$control($f);} ?><button class="btn btn-outline-primary" type="submit" data-search-submit>Show results</button></div>
<?php if($quick??null): ?><a class="btn btn-outline-primary hl-filter-quick" href="<?= H::escape(Q::url($path,$base,$quick['values']+['page'=>null])) ?>"><?= H::escape($quick['label']) ?></a><?php endif; ?>
<?php if($fields): ?><button type="button" class="btn btn-outline-primary" data-filter-open hidden aria-haspopup="dialog" aria-label="<?= H::escape(($filterLabel??'Filters').($chips?' ('.count($chips).')':'')) ?>"><i class="bi bi-filter" aria-hidden="true"></i> Filters<?= $chips?' ('.count($chips).')':'' ?></button><?php endif; ?><?php if($chips): ?><a data-filter-clear href="<?= H::escape(Q::url($path,$clear)) ?>">Clear filters</a><?php endif; ?></div>
<?php if($fields): ?><details class="hl-filter-fallback"<?= $fieldErrors?' open':'' ?>><summary>Filters<?= $chips?' ('.count($chips).')':'' ?></summary><div data-filter-panel>
<div class="hl-filter-dialog-title"><h2 id="<?= H::escape($id) ?>-title">Filters</h2><button type="button" class="btn btn-outline-primary" data-filter-cancel hidden aria-label="Close filters"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
<div class="hl-filter-fields"><?php foreach($fields as $f){$control($f);} ?></div>
<div class="hl-filter-actions"><button class="btn btn-primary" type="submit">Apply filters</button><a class="btn btn-outline-primary" data-filter-clear href="<?= H::escape(Q::url($path,$clear)) ?>">Clear filters</a><button class="btn btn-outline-primary" type="button" data-filter-cancel hidden>Cancel</button></div>
</div></details><?php endif; ?>
</form>
<?php $needsReset=$chips||!empty($state['q'])||!empty($state['page'])||array_diff_assoc($state,$defaults);if($needsReset): ?><div class="hl-filter-summary">
<?php if($chips): ?><nav class="hl-applied-filters" aria-label="Applied filters"><?php foreach($chips as $chip):$changes=['page'=>null];foreach($chip['keys'] as $key){$changes[$key]=null;} ?><a href="<?= H::escape(Q::url($path,$base,$changes)) ?>" aria-label="<?= H::escape($chip['remove']) ?>"><?= H::escape($chip['label']) ?> <i class="bi bi-x" aria-hidden="true"></i></a><?php endforeach; ?></nav><?php endif; ?>
<a class="hl-reset-view" href="<?= H::escape(Q::url($path,$reset)) ?>">Reset view</a></div><?php endif; ?>
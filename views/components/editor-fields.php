<?php use HorseLane\Support\Html as H;
foreach(\HorseLane\View\EditorSections::groups($fields) as $group):
$invalid=(bool)array_intersect_key($fieldErrors,$group['fields']);
?>
<?php if($group['optional']): ?><details class="hl-editor-section"<?= $invalid?' open':'' ?>><summary><?= H::escape($group['title']) ?> <span class="hl-muted">(optional)</span></summary><?php else: ?><section class="hl-editor-section" aria-label="<?= H::escape($group['title']) ?>"><h2 class="h5"><?= H::escape($group['title']) ?></h2><?php endif; ?>
<div class="hl-editor-grid"><?= $this->render('components/event-fields',['fields'=>$group['fields'],'values'=>$values,'fieldErrors'=>$fieldErrors]) ?></div>
<?php if($group['optional']): ?></details><?php else: ?></section><?php endif; ?>
<?php endforeach; ?>

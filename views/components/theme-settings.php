<?php
use HorseLane\Support\Html as H;
use HorseLane\Identity\ThemePreference as T;
$current=T::resolve($theme??null);$readonly=$readonly??false;$fieldErrors=$fieldErrors??[];
?>
<section class="hl-panel hl-theme-settings mb-4"><div class="hl-panel-heading"><h2>Theme</h2><?php if(!$readonly&&($surface??'my')==='my'): ?><a href="/index.php/account/diary?view=new">Try it in the diary <span aria-hidden="true">→</span></a><?php endif; ?></div>
<p>Choose a look for HorseLane. Your seasonal pictures stay the same.</p>
<?php if(!$readonly): ?><form method="post" action="/index.php/account/settings" data-theme-settings><input type="hidden" name="_csrf" value="<?= H::escape($csrf) ?>"><input type="hidden" name="action" value="theme"><?php endif; ?>
<div class="hl-theme-tiles<?= isset($fieldErrors['theme'])?' is-invalid':'' ?>" id="form-settings-theme" tabindex="-1" role="group" aria-label="Choose a theme"<?= \HorseLane\View\FieldFeedback::attributes($fieldErrors,'theme','form-settings-theme') ?>><?php foreach(T::THEMES as $key=>$label): ?>
<?php if(!$readonly): ?><button type="submit" name="theme" value="<?= $key ?>" class="hl-theme-tile" aria-pressed="<?= $current===$key?'true':'false' ?>" data-theme-choice><?php else: ?><div class="hl-theme-tile"><?php endif; ?>
<span class="hl-theme-swatch" data-theme="<?= $key ?>" aria-hidden="true"><i></i></span><span class="hl-theme-name"><?= H::escape($label) ?><?php if(!$readonly): ?><i class="bi bi-check-circle" aria-hidden="true"></i><?php endif; ?></span><?php if($key===T::DEFAULT): ?><small>Default</small><?php endif; ?>
<?= $readonly?'</div>':'</button>' ?><?php endforeach; ?></div>
<?= \HorseLane\View\FieldFeedback::message($fieldErrors,'theme','form-settings-theme') ?>
<?php if(!$readonly): ?></form><p class="small hl-muted mt-2 mb-0" role="status" data-theme-status><?= H::escape(T::THEMES[$current]) ?> is saved to your account and follows you across devices and portals.</p><?php endif; ?></section>

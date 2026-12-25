<?php
use HorseLane\Support\Html as H;
use HorseLane\View\SidebarNavigation as N;
// Every permitted nonempty group, including future/single-link groups, shares one disclosure.
foreach($groups as $label=>$items):if(!$items){continue;}$groupId=N::groupId($label);$linksId='portal-nav-'.$groupId;
?>
<div class="hl-account-nav-group"><details data-nav-group="<?= H::escape($groupId) ?>"<?= isset($items[$active])?' data-current="true"':'' ?><?= in_array($groupId,$expanded,true)?' open':'' ?>>
<summary class="hl-nav-group-title" aria-controls="<?= H::escape($linksId) ?>"><span><?= H::escape($label) ?></span></summary>
<div id="<?= H::escape($linksId) ?>" class="hl-nav-group-links">
<?php foreach($items as $key=>$item): ?><a class="nav-link<?= $active===$key?' active':'' ?>" href="<?= H::escape($item['url']) ?>" data-nav-key="<?= H::escape($key) ?>"<?= $active===$key?' aria-current="page"':'' ?>><span class="hl-nav-ornament" aria-hidden="true"></span><span><?= H::escape($item['label']) ?></span></a><?php endforeach; ?>
<?php if($label==='Account'): ?><?= $this->render('components/signout-button',['csrf'=>$csrf]) ?><?php endif; ?>
</div></details></div>
<?php endforeach; ?>

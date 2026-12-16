<?php use HorseLane\Support\Html as H; ?>
<nav aria-label="<?= H::escape($label) ?>" class="nav nav-pills gap-2 mb-4">
<?php foreach($links as $key=>$link): ?><a class="nav-link<?= $active===$key?' active':'' ?>" href="<?= H::escape($link['url']) ?>"<?= $active===$key?' aria-current="page"':'' ?>><?= H::escape($link['label']) ?></a><?php endforeach; ?>
</nav>

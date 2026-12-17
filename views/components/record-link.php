<?php use HorseLane\Support\Html as H; ?>
<?php if(($href??null)!==null): ?><a href="<?= H::escape($href) ?>"><?= H::escape($label) ?></a><?php else: ?><?= H::escape($label) ?><?php endif; ?>

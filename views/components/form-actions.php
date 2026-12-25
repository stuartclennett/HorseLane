<?php use HorseLane\Support\Html as H; ?>
<div class="hl-form-actions"><button class="btn btn-primary" type="submit"><?= H::escape($label??'Save changes') ?></button><?php if(!empty($cancelHref)): ?><a class="btn btn-outline-secondary" href="<?= H::escape($cancelHref) ?>">Cancel</a><?php endif; ?></div>

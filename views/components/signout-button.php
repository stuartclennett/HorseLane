<?php use HorseLane\Support\Html as H; ?>
<form method="post" action="/index.php/account/logout">
<input type="hidden" name="_csrf" value="<?= H::escape($csrf) ?>">
<?php if($everywhere??false): ?><input type="hidden" name="everywhere" value="1"><?php endif; ?>
<button class="<?= ($everywhere??false)?'btn btn-outline-primary':'nav-link w-100 text-start' ?>" type="submit"><?= ($everywhere??false)?'Sign out everywhere':'Sign out' ?></button>
</form>

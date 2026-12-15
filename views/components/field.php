<?php use HorseLane\Support\Html as H; ?>
<div class="mb-4">
    <label class="form-label" for="<?= H::escape($name) ?>"><?= H::escape($label) ?> <span class="hl-muted fw-normal">(required)</span></label>
    <input class="form-control<?= $error !== null ? ' is-invalid' : '' ?>" id="<?= H::escape($name) ?>" name="<?= H::escape($name) ?>" value="<?= H::escape($value) ?>" maxlength="80" required aria-describedby="<?= H::escape($name) ?>-help<?= $error !== null ? ' ' . H::escape($name) . '-error' : '' ?>"<?= $error !== null ? ' aria-invalid="true"' : '' ?>>
    <div class="form-text" id="<?= H::escape($name) ?>-help"><?= H::escape($help) ?></div>
    <?php if ($error !== null): ?><div class="invalid-feedback" id="<?= H::escape($name) ?>-error"><?= H::escape($error) ?></div><?php endif; ?>
</div>

<?php
use HorseLane\Support\Html as H;
$reversed = ($dark ?? false) === true;
$compact = ($responsive ?? true) === true;
$suffix = $reversed ? '-white' : '';
?>
<picture class="hl-brand<?= ($small ?? false) === true ? ' hl-brand-small' : '' ?><?= !$compact ? ' hl-brand-static' : '' ?>">
    <?php if ($compact): ?><source media="(max-width: 575.98px)" srcset="/assets/branding/monogram<?= H::escape($suffix) ?>.svg" width="255" height="220"><?php endif; ?>
    <img src="/assets/branding/wordmark<?= H::escape($suffix) ?>.svg" width="935" height="230" alt="HorseLane">
</picture>

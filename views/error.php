<?php
use HorseLane\Support\Html as H;
[$title, $message] = match ($status) {
    400 => ['Request not accepted', 'Check the address and try again using the correct secure HorseLane address.'],
    403 => ['Access unavailable', 'This request is not authorised. No access has been granted by this address.'],
    404 => ['Page not found', 'The page may have moved or may not be available.'],
    405 => ['Method not allowed', 'This page does not accept that request method.'],
    413 => ['Request too large', 'Reduce the size of the submitted information and try again.'],
    429 => ['Please wait a moment', 'Too many example submissions. Wait a minute before trying again.'],
    default => ['Something went wrong', 'Please try again later.'],
};
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= H::escape($title) ?> · HorseLane</title><?= $this->render('components/favicons') ?><link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css"><link rel="stylesheet" href="/assets/css/horselane.css"></head><body><main class="hl-error-page container"><a class="hl-brand-link" href="/"><?= $this->render('components/brand', ['responsive' => false]) ?></a><p class="hl-eyebrow mt-5">Request <?= H::escape($status) ?></p><h1><?= H::escape($title) ?></h1><p class="hl-muted"><?= H::escape($message) ?></p><p class="small hl-muted">Reference <?= H::escape($requestId) ?></p></main></body></html>

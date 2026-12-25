<?php use HorseLane\Support\Html as H; ?>
<!doctype html><html lang="en-GB" data-theme="<?= H::escape(\HorseLane\Identity\ThemePreference::resolve($theme??null)) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title><?= H::escape($title) ?> · HorseLane</title>
<?= $this->render('components/favicons') ?>
<link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
<link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="/assets/css/horselane.css">
<link rel="stylesheet" href="/assets/css/experience.css">
<link rel="stylesheet" href="/assets/css/themes.css">
<link rel="stylesheet" href="/assets/css/editors.css">
<link rel="stylesheet" href="/assets/css/collections.css">
<link rel="stylesheet" href="/assets/css/business.css">
<link rel="stylesheet" href="/assets/css/workflows.css">
<script defer src="/assets/js/workflows.js"></script>
<link rel="stylesheet" href="/assets/css/application.css">
<noscript><link rel="stylesheet" href="/assets/css/noscript.css"></noscript>
<script defer src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script defer src="/assets/js/horselane.js"></script>
<script defer src="/assets/js/sidebar.js"></script>
<script defer src="/assets/js/experience.js"></script>
<script defer src="/assets/js/editors.js"></script>
<script defer src="/assets/js/collections.js"></script>
<script defer src="/assets/js/business.js"></script>
</head><body><a class="hl-skip" href="#main">Skip to content</a>

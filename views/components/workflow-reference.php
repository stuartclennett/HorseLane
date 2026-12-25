<?php use HorseLane\Support\Html as H; ?>
<section id="workflow-patterns" class="hl-reference-section"><h2>Editing, booking and getting started</h2><p>Shared E–G patterns. These examples change no records; operational permissions and existing services remain authoritative.</p>
<form method="get" action="/index.php/design-system#workflow-patterns" data-workflow-form class="hl-panel hl-workflow-form">
<?= $this->render('components/editor-fields',['fields'=>['name'=>['Customer name','text',true],'starts_on'=>['Start date','date',true],'notes'=>['Private organisation notes','textarea']],'values'=>['name'=>'Example only'],'fieldErrors'=>[]]) ?>
<p class="form-text">Optional sections open when relevant validation needs attention. Save and Cancel stay together in real record forms.</p></form>
<?= $this->render('components/journey-steps',['mode'=>'review']) ?>
<p>Selection is not a reservation. Confirmation and approval follow the existing policy. Onboarding derives progress from authorised saved records and never supplies access.</p><a href="/index.php/account/getting-started">Open Getting started</a></section>

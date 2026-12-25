<?php use HorseLane\Support\Html as H;$page='getting-started';$screen='overview';$data=['navigation_organisation'=>$guide['organisation']]; ?>
<?= $this->render('layouts/head',['title'=>$guide['title']]) ?>
<?= $this->render('components/topbar',['context'=>$surface==='my'?'Personal portal':'Organisation portal','mobileTarget'=>'account-menu','brandHref'=>'/index.php/account/home','identity'=>$actor,'accountLayout'=>true]) ?>
<div class="hl-shell hl-account-shell"><?= $this->render('components/account-sidebar',compact('actor','surface','page','screen','data','csrf')) ?><main id="main" class="hl-workspace"><div class="hl-page-width">
<?= $this->render('components/scenic-heading',['title'=>$guide['title'],'scene'=>$surface==='my'?'home':'health-care','compact'=>true,'summary'=>$guide['summary']]) ?>
<p class="hl-onboarding-return"><a class="btn btn-outline-primary" href="<?= H::escape($guide['dashboard']) ?>"><?= $surface==='my'?'Go to Home':($guide['organisation']?'Go to dashboard':'Choose an organisation') ?></a> <span class="hl-muted">All steps are optional. Saved changes keep your place.</span></p>
<?= $this->render('components/getting-started',compact('guide','surface')) ?>
</div></main></div><?= $this->render('components/application-footer') ?></body></html>

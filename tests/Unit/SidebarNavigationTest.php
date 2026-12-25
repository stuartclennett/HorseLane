<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\{OrganisationNavigation,Renderer,SidebarNavigation as N};
use PHPUnit\Framework\TestCase;

final class SidebarNavigationTest extends TestCase
{
    private function shell(array $types=['livery'],bool $restricted=false):array
    {
        return ['organisation'=>['id'=>7,'name'=>'Synthetic business'],'types'=>$types,'capabilities'=>['organisation.manage'=>!$restricted,'activity.read'=>!$restricted,'contact.read'=>!$restricted,'horse.read'=>!$restricted,'location.read'=>!$restricted,'location.manage'=>!$restricted,'facility.read'=>!$restricted,'facility.manage'=>!$restricted],'sites'=>$restricted?['horse.read'=>[2]]:[],'facilities'=>[],'teaching'=>false,'teams'=>false];
    }
    public function testOnlyOverviewAndExistingPrimaryActivityOpenOnFreshDashboard():void
    {
        foreach([[['livery'],'livery-management'],[['club'],'riding-club'],[['venue'],'facilities-hire'],[['instructor'],'events-tuition'],[['livery','club','venue'],'livery-management'],[['club','livery'],'riding-club']] as [$types,$primary]){$shell=$this->shell($types);self::assertSame(['overview',$primary],N::expanded(OrganisationNavigation::groups($shell),$shell,'app','dashboard'));}
        $shell=$this->shell(['club'],true);$groups=OrganisationNavigation::groups($shell);self::assertArrayNotHasKey('Riding club',$groups);self::assertSame(['overview'],N::expanded($groups,$shell,'app','dashboard'));
        $shell=$this->shell(['livery'],true);self::assertSame(['overview','livery-management'],N::expanded(OrganisationNavigation::groups($shell),$shell,'app','dashboard'));
        self::assertSame(['organisation'],N::expanded(OrganisationNavigation::groups(null),null,'app','organisations'));
    }
    public function testAllCurrentFutureSingleLinkGroupsUseIndependentNativeDisclosures():void
    {
        $shell=$this->shell(['livery','club','venue','instructor']);$groups=OrganisationNavigation::groups($shell);$groups['Future single section']=['future'=>['label'=>'Long <untrusted> destination','url'=>'/future?name=<test>']];$groups['Forbidden empty group']=[];
        $html=(new Renderer(dirname(__DIR__,2).'/views'))->render('components/sidebar-groups',['groups'=>$groups,'active'=>'future','expanded'=>N::expanded($groups,$shell,'app','future'),'csrf'=>'synthetic']);$dom=new \DOMDocument();@$dom->loadHTML($html);$x=new \DOMXPath($dom);
        self::assertSame(count($groups)-1,$x->query('//details/summary')->length);self::assertSame(0,$x->query('//details[@name]')->length);self::assertSame(1,$x->query('//a[@aria-current="page"]')->length);self::assertSame('future-single-section',$x->evaluate('string(//details[@data-current]/@data-nav-group)'));self::assertSame(1,$x->query('//details[@data-nav-group="future-single-section"][@open]')->length);
        foreach($x->query('//details') as $detail){$summary=$detail->getElementsByTagName('summary')[0];self::assertSame(1,$x->query('//*[@id="'.$summary->getAttribute('aria-controls').'"]')->length);}
        self::assertSame(1,$x->query('//details[@data-nav-group="account"]//form[@action="/index.php/account/logout"]')->length);self::assertStringNotContainsString('Forbidden empty group',$html);self::assertStringNotContainsString('bi-chevron',$html);self::assertStringContainsString('&lt;untrusted&gt;',$html);self::assertStringContainsString('aria-hidden="true"',$html);
    }
    public function testHorseRoutesNeverFallBackToDashboardAndRelatedRoutesKeepStableIdentity():void
    {
        foreach(['overview','horses','horse','horse-edit','horse-new','admit','association','association-confirm'] as $screen){self::assertSame('horses',N::active('livery',$screen));}
        foreach(['horse','yard-horse'] as $kind){self::assertSame('horses',N::active('records',$kind));}
        self::assertSame('',N::active('livery','unrecognised'));self::assertSame('dashboard',N::active('dashboard','overview'));self::assertSame('packages',N::active('livery','package-edit'));self::assertSame('admissions',N::active('livery','depart'));self::assertSame('customers',N::active('records','contact'));self::assertSame('events-events',N::active('events','entry'));self::assertSame('events-programmes',N::active('events','programmes'));self::assertSame('booking-rules',N::active('bookings','rule'));self::assertSame('care-appointments',N::active('care','appointments'));
    }
    public function testDisclosureScopeIsUnrelatedToSecretsAndResetsForFreshSignInOrAnotherUser():void
    {
        $session=['identity_reference'=>'private-authentication-reference','csrf'=>'private-csrf'];$scope=N::sessionScope($session,['account_id'=>7]);self::assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/',$scope);self::assertSame($scope,N::sessionScope($session,['account_id'=>7]));self::assertNotSame($scope,N::sessionScope($session,['account_id'=>8]));self::assertSame('',N::sessionScope($session,null));self::assertArrayNotHasKey('sidebar_navigation',$session);self::assertNotSame($scope,N::sessionScope($session,['account_id'=>7]));self::assertSame('private-authentication-reference',$session['identity_reference']);self::assertSame('private-csrf',$session['csrf']);
    }
    public function testDeepLinksRevealOnlyTheirPermittedContainingGroupAndKeepPersonalDestinations():void
    {
        $shell=$this->shell();$groups=OrganisationNavigation::groups($shell);self::assertSame(['overview','livery-management','people'],N::expanded($groups,$shell,'app','customers'));
        $html=(new Renderer(dirname(__DIR__,2).'/views'))->render('components/account-sidebar',['actor'=>['display_name'=>'Synthetic owner'],'surface'=>'my','page'=>'care','screen'=>'history','csrf'=>'synthetic']);self::assertStringContainsString('/index.php/account/horses?view=invitations&amp;kind=link',$html);self::assertStringContainsString('data-nav-key="care-history" aria-current="page"',$html);self::assertStringContainsString('data-nav-group="personal" open',$html);self::assertStringContainsString('data-nav-group="care-records" data-current="true" open',$html);
    }
}

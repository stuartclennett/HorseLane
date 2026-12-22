<?php
declare(strict_types=1);
namespace HorseLane\Tests\Integration;

use HorseLane\Identity\ThemePreference as T;
use HorseLane\Tests\Support\{CareFixture,DatabaseTestCase};

final class ThemePreferenceTest extends DatabaseTestCase
{
    use CareFixture;
    public function testPreferenceFollowsTheAccountAcrossFreshPortalSessionsWithoutChangingOrganisation():void
    {
        $a=$this->actor();$b=$this->actor();[$org]=$this->yard($a);$this->org->workspace($a['app'],$org);
        self::assertSame(T::DEFAULT,$this->identity->accountForSession($a['my'],'my')['theme']);
        foreach(array_keys(T::THEMES) as $theme){$this->identity->saveThemePreference($a['my'],'my',$theme);self::assertSame($theme,$this->identity->accountForSession($a['app'],'app')['theme']);self::assertSame(T::DEFAULT,$this->identity->accountForSession($b['my'],'my')['theme']);}
        $this->identity->saveThemePreference($a['app'],'app','pine');$fresh=$this->identity->authenticate($a['email'],'Synthetic care test passphrase 2033.','my','127.0.0.1');
        self::assertSame('pine',$this->identity->accountForSession($fresh,'my')['theme']);self::assertSame($org,(int)self::$pdo->query('SELECT last_organisation_id FROM account_workspace_preferences WHERE account_id='.(int)$a['account_id'])->fetchColumn());
        $this->identity->logout($fresh,'my');$this->denied(fn()=>$this->identity->saveThemePreference($fresh,'my','saddle'));self::assertSame('pine',$this->identity->accountForSession($a['app'],'app')['theme']);
    }
    public function testUnknownPreferencesFallBackAndSubmittedValuesAreAllowlisted():void
    {
        $a=$this->actor();self::$pdo->prepare('INSERT INTO account_workspace_preferences(account_id,theme_key) VALUES (?,?)')->execute([$a['account_id'],'old-theme']);
        self::assertSame(T::DEFAULT,$this->identity->accountForSession($a['my'],'my')['theme']);
        foreach(['../../secret','',[],null,'<style>'] as $bad){$this->denied(fn()=>$this->identity->saveThemePreference($a['my'],'my',$bad));}
        self::assertSame('old-theme',self::$pdo->query('SELECT theme_key FROM account_workspace_preferences WHERE account_id='.(int)$a['account_id'])->fetchColumn());
    }
}

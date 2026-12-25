<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Identity\Passwords;
use PHPUnit\Framework\TestCase;
require_once dirname(__DIR__,2).'/bin/support/AvondaleCredentials.php';

final class AvondaleCredentialsTest extends TestCase
{
    public function testDistinctFirstNamesAndConflictsAreIndependentOfRowOrder():void
    {
        $people=['a'=>['name'=>'Alex Reed'],'b'=>['name'=>'Alex Stone'],'c'=>['name'=>'Jade'],'c08'=>['name'=>'Madison Buckley']];
        $emails=\AvondaleCredentials::emails($people);self::assertSame(['a'=>'alex.reed@avondale.example','b'=>'alex.stone@avondale.example','c'=>'jade@avondale.example'],$emails);self::assertSame($emails,\AvondaleCredentials::emails(array_reverse($people,true)));
    }
    public function testAmbiguousNamesNeverAcquireInventedNumericSuffixes():void
    {$this->expectException(\RuntimeException::class);\AvondaleCredentials::emails(['a'=>['name'=>'Jade'],'b'=>['name'=>'Jade Smith']]);}
    public function testDuplicateFullNamesAreRejected():void
    {$this->expectException(\RuntimeException::class);\AvondaleCredentials::emails(['a'=>['name'=>'Alex Reed'],'b'=>['name'=>'Alex Reed']]);}
    public function testSharedSettingUsesExistingPolicyAndRetainsSaltedHashesAcrossResets():void
    {
        $password=str_repeat('unit fixture ',3);$settings=[\AvondaleCredentials::SETTING=>$password];
        $state=['dataset'=>'avondale-v2','ids'=>['accounts'=>['a'=>101,'b'=>102]],'people'=>['a'=>['name'=>'Alex Reed'],'b'=>['name'=>'Jade'],'c08'=>['name'=>'Madison Buckley']]];
        $next=\AvondaleCredentials::prepare($state,$settings);self::assertSame($state['ids'],$next['ids']);self::assertSame($next,\AvondaleCredentials::prepare($next,$settings));
        foreach(['a','b'] as $key){self::assertTrue(Passwords::verify($password,$next['people'][$key]['password_hash']));self::assertFalse(Passwords::needsRehash($next['people'][$key]['password_hash']));self::assertSame($password,$next['people'][$key]['password']);}
        self::assertNotSame($next['people']['a']['password_hash'],$next['people']['b']['password_hash']);self::assertArrayNotHasKey('email',$next['people']['c08']);
    }
    public function testWeakConfigurationIsRejectedByApplicationPolicy():void
    {$this->expectException(\HorseLane\Http\FormError::class);\AvondaleCredentials::password([\AvondaleCredentials::SETTING=>'short']);}
    public function testGeneratedMemorableValueMeetsUnchangedPolicy():void
    {$value=\AvondaleCredentials::generate();Passwords::validate($value);self::assertGreaterThanOrEqual(15,mb_strlen($value));self::assertLessThanOrEqual(128,mb_strlen($value));self::assertCount(6,explode('-',$value));}
}

<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Events\EventForms;
use HorseLane\View\{EditorSections,Renderer};
final class EditorSectionsTest extends \PHPUnit\Framework\TestCase
{
    public function testEveryExistingBusinessFieldIsKeptExactlyOnce():void
    {
        foreach(['members','events','items','types','instructors','generate','reserve','blocks','attendance','messages','move','entry'] as $section){
            foreach(['competition','clinic','lesson'] as $kind){
                $fields=EventForms::fields($section,[],['kind'=>$kind,'starts_at'=>'2026-12-24 09:00:00','ends_at'=>'2026-12-25 18:00:00','timezone'=>'Europe/London']);$found=[];
                foreach(EditorSections::groups($fields) as $group){foreach($group['fields'] as $name=>$field){self::assertArrayNotHasKey($name,$found);self::assertSame($fields[$name],$field);$found[$name]=$field;}if($group['optional']){self::assertFalse((bool)array_filter($group['fields'],static fn($f)=>$f[2]??false));}}
                self::assertEqualsCanonicalizing(array_keys($fields),array_keys($found));
            }
        }
    }
    public function testFailedSaveKeepsValuesEscapesTextAndOpensTheAffectedOptionalSection():void
    {
        $html=(new Renderer(dirname(__DIR__,2).'/views'))->render('components/editor-fields',['fields'=>['name'=>['Name','text',true],'notes'=>['Notes','textarea']],'values'=>['name'=>'Saved horse','notes'=>'<script>bad()</script>'],'fieldErrors'=>['notes'=>'Please shorten these notes.']]);
        self::assertStringContainsString('value="Saved horse"',$html);self::assertStringNotContainsString('<script>bad()',$html);self::assertStringContainsString('&lt;script&gt;bad()&lt;/script&gt;',$html);self::assertStringContainsString('<details class="hl-editor-section" open>',$html);self::assertStringContainsString('aria-invalid="true"',$html);self::assertStringContainsString('event-notes-error',$html);
    }
    public function testUnknownFieldsAreNotDiscardedByPresentation():void
    {
        $fields=['future_field'=>['Additional fact','text',true]];$groups=EditorSections::groups($fields);self::assertSame($fields,$groups[0]['fields']);self::assertFalse($groups[0]['optional']);
    }
}

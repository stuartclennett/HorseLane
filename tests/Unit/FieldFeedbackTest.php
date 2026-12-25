<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Http\FormError;
use HorseLane\Records\RecordFields;
use HorseLane\View\FieldFeedback;
use PHPUnit\Framework\TestCase;

final class FieldFeedbackTest extends TestCase
{
    public function testSummaryReportsDistinctProblemsOnceWithoutInventedFieldLinks():void
    {
        $html=FieldFeedback::summary('Choose another time.',['start_time'=>'Choose another time.',''=>'The ring is booked.','other'=>'Choose another time.'],['start_time'=>'event-start_time']);
        self::assertSame(1,substr_count($html,'Choose another time.'));
        self::assertSame(1,substr_count($html,'The ring is booked.'));
        self::assertSame(1,substr_count($html,'<a '));
        self::assertStringContainsString('href="#event-start_time"',$html);
        self::assertSame('',FieldFeedback::summary(null,[]));
        self::assertStringContainsString('&lt;check&gt;',FieldFeedback::summary('<check>',[]));
    }
    public function testCollectionLocationFilterRendersWithoutFieldClosureLocals():void
    {
        $renderer=new \HorseLane\View\Renderer(dirname(__DIR__,2).'/views');
        set_error_handler(static function(int $severity,string $message,string $file,int $line):never{throw new \ErrorException($message,0,$severity,$file,$line);});
        try{$html=$renderer->render('records',['surface'=>'app','actor'=>['display_name'=>'Alex Morton'],'csrf'=>'synthetic','kind'=>'location','org'=>1,'site'=>null,'id'=>null,'mode'=>'list','row'=>null,'rows'=>[],'providers'=>[],'base'=>'/index.php/account/records?kind=location&organisation=1','data'=>['can_edit'=>true,'navigation_organisation'=>['id'=>1,'name'=>'Willowbrook Equestrian'],'record_locations'=>[['id'=>3,'name'=>'Willowbrook Yard']]],'error'=>null,'notice'=>null,'input'=>[],'values'=>null,'fieldErrors'=>[]]);}
        finally{restore_error_handler();}
        self::assertStringContainsString('All permitted locations',$html);self::assertStringContainsString('id="records-filter-location"',$html);self::assertStringContainsString('for="records-filter-location"',$html);
    }
    public function testFeedbackIsEscapedAndProgrammaticallyAssociated():void
    {
        $errors=['email'=>'Enter <valid> email.'];
        self::assertStringContainsString('aria-invalid="true"',FieldFeedback::attributes($errors,'email','record-email'));
        self::assertStringContainsString('aria-describedby="record-email-error"',FieldFeedback::attributes($errors,'email','record-email'));
        self::assertStringContainsString('Enter &lt;valid&gt; email.',FieldFeedback::message($errors,'email','record-email'));
        self::assertSame('',FieldFeedback::message($errors,'name','record-name'));
    }
    public function testRecordValidationIdentifiesTheFieldWithoutEchoingItsValue():void
    {
        try{RecordFields::validate('person',['first_name'=>'Sophie','surname'=>'Turner','email'=>'not-an-email']);self::fail('Invalid email accepted.');}
        catch(FormError $e){self::assertSame('email',$e->field);self::assertStringNotContainsString('not-an-email',$e->getMessage());}
    }
    public function testNestedContactValidationIdentifiesTheExactEntry():void
    {
        try{RecordFields::validate('person',['first_name'=>'Sophie','surname'=>'Turner','methods'=>[['label'=>'Office','value'=>'unrecognised']]]);self::fail('Invalid contact accepted.');}
        catch(FormError $e){self::assertSame('methods[0][value]',$e->field);}
    }
}

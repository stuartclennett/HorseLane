<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\Http\FormError;
use HorseLane\Records\RecordFields;
use HorseLane\View\FieldFeedback;
use PHPUnit\Framework\TestCase;

final class FieldFeedbackTest extends TestCase
{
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

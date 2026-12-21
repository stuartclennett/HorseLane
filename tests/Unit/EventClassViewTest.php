<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;

use HorseLane\View\Renderer;
use PHPUnit\Framework\TestCase;

final class EventClassViewTest extends TestCase
{
    private function render(array $input=[],?string $error=null,array $fieldErrors=[]):string
    {
        $view=new Renderer(dirname(__DIR__,2).'/views');$base=['actor'=>['display_name'=>'Alex Morton'],'csrf'=>'synthetic'];$out=[];
        require dirname(__DIR__,2).'/bin/support/M7Layout.php';
        $item+=['reserved'=>1,'class_type_code'=>'show-jumping','jump_height_cm'=>70,'judge_name'=>'Grace Morgan','instructions'=>'Follow the steward','horse_required'=>1];
        return $view->render('events',array_replace($m7base,['section'=>'items','mode'=>'edit','id'=>1,'event'=>1,'detail'=>array_replace($detail,['items'=>[$item]]),'row'=>$item,'input'=>$input,'error'=>$error,'fieldErrors'=>$fieldErrors]));
    }
    public function testClassEditorPopulatesTimesAndCorrectLinkedHierarchy():void
    {
        $html=$this->render();$dom=new \DOMDocument();@$dom->loadHTML($html);$x=new \DOMXPath($dom);
        self::assertSame('10:00',$x->evaluate('string(//input[@id="event-start_time"]/@value)'));
        self::assertSame('Grace Morgan',$x->evaluate('string(//input[@id="event-judge_name"]/@value)'));
        self::assertSame('Edit Class',$x->evaluate('string(//h1)'));
        $crumb=$x->query('//nav[@aria-label="Breadcrumb"]')->item(0);self::assertNotNull($crumb);
        self::assertSame(['Bracken Vale Riding Club','Shows','Bracken Vale Winter Show','Edit Class'],array_map(static fn($n)=>trim($n->textContent),iterator_to_array($x->query('.//li',$crumb))));
        self::assertStringNotContainsString('Session',$crumb->textContent);
        self::assertSame('/index.php/account/events?organisation=1&section=events&view=list&kind=competition',$x->evaluate('string(.//li[2]/a/@href)',$crumb));
        self::assertStringContainsString('confirm_timetable_change',$html);
    }
    public function testSummaryDeduplicatesAndRetainsOnlyAppropriateFieldFeedback():void
    {
        $message='Enter a valid 24-hour Start Time.';
        $html=$this->render(['action'=>'item','start_time'=>'25:00','judge_name'=>'Emma Field'],$message,['start_time'=>$message]);
        $dom=new \DOMDocument();@$dom->loadHTML($html);$x=new \DOMXPath($dom);
        self::assertSame(1,$x->query('//*[@data-error-summary]//li')->length);
        self::assertSame('#event-start_time',$x->evaluate('string(//*[@data-error-summary]//a/@href)'));
        self::assertSame(1,$x->query('//input[@id="event-start_time" and @aria-invalid="true"]')->length);
        self::assertSame('25:00',$x->evaluate('string(//input[@id="event-start_time"]/@value)'));
        self::assertSame('Emma Field',$x->evaluate('string(//input[@id="event-judge_name"]/@value)'));
        $html=$this->render(['action'=>'item'],'This ring is already in use.',[''=>'This ring is already in use.']);
        @$dom->loadHTML($html);$x=new \DOMXPath($dom);self::assertSame(0,$x->query('//*[@data-error-summary]//a')->length);self::assertSame(0,$x->query('//*[@aria-invalid="true"]')->length);
    }
}

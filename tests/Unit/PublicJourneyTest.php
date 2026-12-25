<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\{PublicJourney,Renderer};
final class PublicJourneyTest extends \PHPUnit\Framework\TestCase
{
    public function testProgressNeverClaimsSelectionIsConfirmationAndPolicyLabelsRemainDistinct():void
    {
        self::assertSame(1,PublicJourney::step('availability'));self::assertSame(2,PublicJourney::step('verify'));self::assertSame(3,PublicJourney::step('review'));self::assertSame(4,PublicJourney::step('detail'));
        self::assertSame('Confirm booking',PublicJourney::bookingAction(['approval_mode'=>'none']));self::assertSame('Request booking',PublicJourney::bookingAction(['approval_mode'=>'all']));self::assertSame('Submit booking',PublicJourney::bookingAction(['approval_mode'=>'first']));
        $html=(new Renderer(dirname(__DIR__,2).'/views'))->render('components/journey-steps',['mode'=>'verify','eventJourney'=>true]);self::assertSame(1,substr_count($html,'aria-current="step"'));self::assertStringContainsString('Your details',$html);self::assertStringContainsString('Manage your entry',$html);
    }
    public function testPublicCardsUseOnlyGivenProjectionAndEscapeNames():void
    {
        $html=(new Renderer(dirname(__DIR__,2).'/views'))->render('components/public-event-list',['collection'=>[['id'=>1,'organisation_id'=>2,'title'=>'<script>secret</script>','kind'=>'competition','starts_at'=>'2026-12-24 10:00:00','timezone'=>'Europe/London','venue_name'=>'Meadow','eligibility'=>'members']],'org'=>2,'url'=>static fn($q)=>'/index.php/events?'.http_build_query($q)]);
        self::assertStringNotContainsString('<script>',$html);self::assertStringContainsString('&lt;script&gt;secret&lt;/script&gt;',$html);self::assertStringContainsString('For current club members',$html);self::assertSame(1,substr_count($html,'view=detail'));self::assertStringNotContainsString('View details, prices and places',$html);self::assertStringNotContainsString('£0.00',$html);
    }
}

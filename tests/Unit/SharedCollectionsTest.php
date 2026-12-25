<?php
declare(strict_types=1);
namespace HorseLane\Tests\Unit;
use HorseLane\View\{CollectionFilters as Q,CustomerCollection,CalendarAgenda,Renderer};
use HorseLane\Http\FormError;
use PHPUnit\Framework\TestCase;

final class SharedCollectionsTest extends TestCase
{
    public function testFilterValidationAndCriteriaHaveSafeLocalStateAndOneDateRange():void
    {
        Q::validate(['from'=>'2026-12-01','to'=>'2027-01-01'],['from','to']);
        $chips=Q::chips([['name'=>'status','label'=>'Status','options'=>['pending'=>'Awaiting approval']],['name'=>'from','label'=>'From'],['name'=>'to','label'=>'To'],['name'=>'date','label'=>'Date','criterion'=>false]],['status'=>'pending','from'=>'2026-12-01','to'=>'2027-01-01','date'=>'2026-12-22']);
        self::assertCount(2,$chips);self::assertSame(['from','to'],$chips[1]['keys']);self::assertStringContainsString('Awaiting approval',$chips[0]['remove']);
        self::assertSame(['q'=>'Willow'],Q::restore('q=Willow&organisation=99&return=https%3A%2F%2Fevil.example',['q']));self::assertSame([],Q::restore(['not text'],['q']));
        foreach([['from'=>'bad'],['from'=>'2026-12-20','to'=>'2026-12-19'],['q'=>['bad']]] as $invalid){try{Q::validate($invalid,['q','from','to']);self::fail('Invalid filters accepted');}catch(FormError $e){self::assertContains($e->field,['q','from','to']);}}
        self::assertStringNotContainsString('page=',Q::url('/index.php/account/bookings',['q'=>'Willow','page'=>8],['page'=>null]));
    }
    public function testCustomerSearchUsesPermittedHorseAndContactDataBeforePagination():void
    {
        $records=['contacts'=>[],'horses'=>[]];for($i=1;$i<=35;$i++){$records['contacts'][]=['id'=>$i,'name'=>$i<3?'Olivia Banks':'Customer '.str_pad((string)$i,2,'0',STR_PAD_LEFT),'email'=>$i===2?'different@fiction.example':null,'active_link_id'=>$i===1?12:null,'profile'=>[]];}
        $records['horses']=[['id'=>8,'contact_id'=>2,'location_id'=>3,'name'=>'Willow','registered_name'=>'Oakfield Willow']];
        $page=CustomerCollection::build($records,[]);self::assertCount(30,$page['rows']);self::assertSame(35,$page['total']);self::assertTrue($page['has_next']);
        $found=CustomerCollection::build($records,['q'=>'Oakfield']);self::assertSame(2,$found['rows'][0]['id']);self::assertSame(1,$found['total']);self::assertSame([3],$found['rows'][0]['collection_locations']);
        self::assertSame(1,CustomerCollection::build($records,['account'=>'linked'])['rows'][0]['id']);self::assertSame(2,CustomerCollection::build($records,['location'=>'3'])['rows'][0]['id']);self::assertSame(1,CustomerCollection::build($records,['page'=>'99'])['page']);
        $names=CustomerCollection::build($records,['q'=>'Olivia']);self::assertSame([1,2],array_column($names['rows'],'id'));self::assertSame([2,1],array_column(CustomerCollection::build($records,['q'=>'Olivia','sort'=>'name-desc'])['rows'],'id'));
        self::assertSame(0,CustomerCollection::build($records,['q'=>'Unavailable private horse'])['total']);
    }
    private function data():array
    {
        return ['appointments'=>[['id'=>1,'status'=>'scheduled','starts_at'=>'2026-12-21 09:30:00','ends_at'=>'2026-12-21 10:30:00','timezone'=>'Europe/London','all_day'=>0,'title'=>'Farrier visit','category'=>'farrier','kind'=>'care','horse_name'=>'Willow','provider_id'=>3,'provider_snapshot'=>['name'=>'Morgan Finch'],'arranger'=>'owner'],['id'=>2,'status'=>'scheduled','starts_at'=>'2026-12-23 14:00:00','ends_at'=>'2026-12-23 15:00:00','timezone'=>'Europe/London','all_day'=>0,'title'=>'Winter schooling','category'=>'other','kind'=>'event','horse_name'=>'Bramble']],
            'dues'=>[['id'=>4,'status'=>'open','due_date'=>'2026-12-20','title'=>'Vaccination','category'=>'vaccination','horse_name'=>'Willow']]];
    }
    public function testWeekCoversMondayAndDaySelectionKeepsOverdueSeparate():void
    {
        $a=CalendarAgenda::build($this->data(),['date'=>'2026-12-23','calendar_view'=>'week'],'2026-12-23');self::assertSame('2026-12-21',$a['start']->format('Y-m-d'));self::assertArrayHasKey('2026-12-21',$a['groups']);self::assertCount(1,$a['overdue']);self::assertSame(1,$a['counts']['2026-12-23']);
        $a=CalendarAgenda::build($this->data(),['date'=>'2026-12-23','calendar_view'=>'week','day'=>'2026-12-23'],'2026-12-23');self::assertSame(['2026-12-23'],array_keys($a['groups']));self::assertCount(2,$a['events']);
        $a=CalendarAgenda::build($this->data(),['date'=>'2026-12-23','calendar_view'=>'week','provider'=>'3','arranger'=>'owner','q'=>'Willow'],'2026-12-23');self::assertCount(1,$a['events']);self::assertSame('Farrier visit',$a['events'][0]['title']);self::assertSame('Morgan Finch',$a['events'][0]['provider']);
    }
    public function testCrossMonthAllDayEndingAtMidnightDoesNotInventAnExtraDay():void
    {
        $data=$this->data();$data['appointments']=[array_replace($data['appointments'][0],['starts_at'=>'2026-12-31 00:00:00','ends_at'=>'2027-01-02 00:00:00','all_day'=>1])];$a=CalendarAgenda::build($data,['date'=>'2027-01-01','calendar_view'=>'week'],'2027-01-01');self::assertArrayHasKey('2026-12-31',$a['groups']);self::assertArrayHasKey('2027-01-01',$a['groups']);self::assertArrayNotHasKey('2027-01-02',$a['groups']);self::assertSame('All day',$a['events'][0]['time']);
    }
    public function testCompactSeasonalReferenceUsesExistingFourAssetsAndHeadingHierarchy():void
    {
        $v=new Renderer(dirname(__DIR__,2).'/views');$html=$v->render('components/collections-reference');foreach(['spring','summer','autumn','winter'] as $season){self::assertStringContainsString('data-season="'.$season.'"',$html);}self::assertStringNotContainsString('<h1',$html);self::assertStringContainsString('Reference values only',$html);
        self::assertSame('21–27 Dec 2026',CalendarAgenda::rangeLabel(new \DateTimeImmutable('2026-12-21'),new \DateTimeImmutable('2026-12-27')));self::assertSame('28 Dec 2026 – 3 Jan 2027',CalendarAgenda::rangeLabel(new \DateTimeImmutable('2026-12-28'),new \DateTimeImmutable('2027-01-03')));
    }
    public function testCalendarDoesNotInventAConfirmationForAnUnknownEventState():void
    {
        $event=['id'=>3,'kind'=>'organised-event','date'=>'2026-12-23','time'=>'14:00','title'=>'Club show','category'=>'events','label'=>'Show','source'=>['organisation_id'=>7]];$a=CalendarAgenda::build(['event_calendar'=>[$event]],['date'=>'2026-12-23','calendar_view'=>'week'],'2026-12-23');self::assertNull($a['events'][0]['display_status']);$event['source']['status']='cancelled';$a=CalendarAgenda::build(['event_calendar'=>[$event]],['date'=>'2026-12-23','calendar_view'=>'week'],'2026-12-23');self::assertSame('cancelled',$a['events'][0]['display_status']);
    }
    public function testComponentsUseSingleAccessibleRecordSourceAndNoScriptFilters():void
    {
        $v=new Renderer(dirname(__DIR__,2).'/views');$h=$v->render('components/collection-filters',['id'=>'test-filter','path'=>'/index.php/account/bookings','fixed'=>['organisation'=>7],'state'=>['status'=>'pending','q'=>'Willow'],'primary'=>[['name'=>'q','label'=>'Search','type'=>'search']],'fields'=>[['name'=>'status','label'=>'Status','options'=>[''=>'All','pending'=>'Awaiting approval']]],'fieldErrors'=>['status'=>'Choose a status.']]);
        self::assertStringContainsString('<details',$h);self::assertStringContainsString('data-filter-open hidden',$h);self::assertStringContainsString('aria-invalid="true"',$h);self::assertStringContainsString('Remove status filter, Awaiting approval',$h);self::assertStringContainsString('q=Willow',$h);
        $h=$v->render('components/responsive-records',['caption'=>'Requests','columns'=>[['key'=>'customer','label'=>'Customer','primary'=>true],['key'=>'decision','label'=>'Decision','size'=>'compact']],'rows'=>[['customer'=>'<a href="/record">Olivia Banks</a>','decision'=>'<form method="post"><button id="only-decision">Approve</button></form>']]]);self::assertSame(1,substr_count($h,'id="only-decision"'));self::assertStringContainsString('scope="col"',$h);self::assertStringContainsString('scope="row"',$h);self::assertStringContainsString('role="table"',$h);
    }
    public function testCompactFiltersPreserveScopeAndSearchWithoutCountingSearch():void
    {
        $v=new Renderer(dirname(__DIR__,2).'/views');
        $data=['id'=>'scope-filter','path'=>'/index.php/account/care','fixed'=>['organisation'=>7,'section'=>'history'],'state'=>['horse'=>'all','q'=>'Willow','status'=>'open'],'primary'=>[['name'=>'horse','label'=>'Horse','default'=>'all','options'=>['all'=>'All horses',12=>'Willow']],['name'=>'q','label'=>'Search','type'=>'search']],'fields'=>[['name'=>'status','label'=>'Status','options'=>[''=>'All','open'=>'Open']]]];
        $html=$v->render('components/collection-filters',$data);
        self::assertStringContainsString('Filters (1)',$html);
        self::assertStringNotContainsString('<details class="hl-filter-fallback" open',$html);
        self::assertSame(2,substr_count($html,'data-filter-clear'));
        self::assertStringContainsString('organisation=7&amp;section=history&amp;horse=all&amp;q=Willow',$html);
        $single=$v->render('components/collection-filters',['id'=>'one','path'=>'/index.php/account/events','fields'=>[['name'=>'horse','label'=>'Horse','options'=>[''=>'All horses',12=>'Willow']]]]);
        self::assertStringContainsString('name="horse"',$single);self::assertStringNotContainsString('<details',$single);self::assertStringNotContainsString('data-filter-open',$single);
    }
}

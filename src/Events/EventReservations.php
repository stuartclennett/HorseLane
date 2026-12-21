<?php
declare(strict_types=1);
namespace HorseLane\Events;
use DomainException;
use HorseLane\Http\FormError;

/** Ordinary lessons reserve only the sold interval; event/clinic parent hires remain independent. */
final readonly class EventReservations
{
    public function __construct(private EventService $events){}
    public function available(array $c,array $event,array $item):bool
    {
        if(!$item['facility_id']){return true;}$s=$this->events;$resource=$s->rows('SELECT f.state,f.profile_json,l.state AS location_state,l.profile_json AS location_profile FROM facilities f JOIN locations l ON l.id=f.location_id AND l.organisation_id=f.organisation_id WHERE f.organisation_id=? AND f.id=?',[$c['org'],$item['facility_id']])[0]??null;if(!$resource||$resource['state']==='archived'||$resource['location_state']==='archived'||(json_decode($resource['profile_json']??'{}',true)['inactive']??false)||(json_decode($resource['location_profile']??'{}',true)['inactive']??false)){return false;}
        if($event['block_id']){return (bool)$s->rows('SELECT b.id FROM hire_blocks b JOIN hire_block_facilities f ON f.block_id=b.id AND f.organisation_id=b.organisation_id WHERE b.id=? AND b.organisation_id=? AND f.facility_id=? AND b.active=1 AND b.starts_at<=? AND b.ends_at>=?',[$event['block_id'],$c['org'],$item['facility_id'],$item['starts_at'],$item['ends_at']]);}
        return $event['kind']==='lesson'&&!$s->bookings->conflictsIn($c['org'],(int)$item['facility_id'],$item['starts_at'],$item['ends_at'],null,empty($item['reservation_block_id'])?null:(int)$item['reservation_block_id']);
    }
    public function reserve(array $c,int $order,int $itemId):void
    {
        $s=$this->events;if(!$s->bookings->pdo->inTransaction()){throw new \LogicException('Reservation transaction required.');}$o=$s->row($c,'event_orders',$order);if(!$s->orderControllable($c,$o)){throw new DomainException('Lesson reservation unavailable.');}$item=$s->row($c,'event_items',$itemId);$event=$s->row($c,'organised_events',(int)$item['event_id']);if(!$item['facility_id']||$event['block_id']){return;}if($event['kind']!=='lesson'||!$s->rows("SELECT id FROM event_entries WHERE organisation_id=? AND order_id=? AND item_id=? AND status IN ('pending','confirmed') FOR UPDATE",[$c['org'],$order,$itemId])){throw new DomainException('Reservation requires an authorised private lesson entry.');}
        $f=$s->row($c,'facilities',(int)$item['facility_id']);$location=$s->row($c,'locations',(int)$f['location_id']);if($event['location_id']!=$f['location_id']||$f['state']==='archived'||$location['state']==='archived'||(json_decode($f['profile_json']??'{}',true)['inactive']??false)||(json_decode($location['profile_json']??'{}',true)['inactive']??false)){throw new FormError('items','This lesson facility is unavailable.');}
        if(!$this->available($c,$event,$item)){throw new FormError('items','The lesson facility was reserved by another booking. Nothing was confirmed.');}
        $existing=$item['reservation_block_id']?$s->rows('SELECT * FROM hire_blocks WHERE id=? AND organisation_id=? FOR UPDATE',[$item['reservation_block_id'],$c['org']])[0]??null:null;if($existing&&$existing['active']){if((int)$existing['participation_order_id']!==$order){throw new DomainException('This private lesson interval is already reserved.');}return;}
        $id=$s->insert('hire_blocks',['organisation_id'=>$c['org'],'location_id'=>$f['location_id'],'starts_at'=>$item['starts_at'],'ends_at'=>$item['ends_at'],'timezone'=>$event['timezone'],'private_reason'=>'Private tuition reservation — '.$event['title'],'public_title'=>'','public_description'=>'','active'=>1,'created_by'=>$c['actor']['account_id']??null,'participation_order_id'=>$order]);$s->insert('hire_block_facilities',['block_id'=>$id,'organisation_id'=>$c['org'],'facility_id'=>$f['id']]);$s->update('event_items',$itemId,['reservation_block_id'=>$id]);$s->audit($c,'reserve-lesson','item',$itemId,['order_id'=>$order,'block_id'=>$id]);
    }
    public function releaseIfEmpty(array $c,int $item):void
    {
        $s=$this->events;$r=$s->row($c,'event_items',$item);if(empty($r['reservation_block_id'])||$s->rows("SELECT id FROM event_entries WHERE organisation_id=? AND item_id=? AND status IN ('pending','confirmed') LIMIT 1 FOR UPDATE",[$c['org'],$item])){return;}$s->sql('UPDATE hire_blocks SET active=0,revision=revision+1 WHERE id=? AND organisation_id=? AND participation_order_id IS NOT NULL AND active=1',[$r['reservation_block_id'],$c['org']]);
    }
}

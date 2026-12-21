<?php
declare(strict_types=1);
namespace HorseLane\Events;

use HorseLane\Http\FormError;
use HorseLane\Records\RecordFields;

/** Venue editor adapter over existing locations and tenant-local external venues. */
final readonly class EventVenue
{
    public function __construct(private EventService $events){}

    public function prepare(array $c,array $input,?array $old):array
    {
        if(!array_key_exists('venue_choice',$input)){return $input;}
        $s=$this->events;$choice=EventFields::choice($input,'venue_choice',['own','external','new']);
        if($choice==='own'){
            $site=EventFields::id($input,'location_id',true);$s->require($c,$site);$venue=$s->row($c,'locations',$site);
            if($venue['state']!=='active'){throw new FormError('location_id','Choose an available venue.');}
            // An existing secondary venue reference may describe an established hire.
            $input['external_venue_id']=$old&&$old['location_id']==$site?$old['external_venue_id']:null;
        }else{
            $s->require($c);
            if($choice==='external'){
                if(($input['external_venue_id']??null)==='current'&&$old&&$old['external_venue_id']===null&&$old['location_id']===null){return array_replace($input,['location_id'=>null,'external_venue_id'=>null,'venue_name'=>$old['venue_name']]);}$id=EventFields::id($input,'external_venue_id',true);$venue=$s->row($c,'external_venues',$id);
                if(($old['external_venue_id']??null)!=$id&&(json_decode($venue['profile_json']??'{}',true)['inactive']??false)){throw new FormError('external_venue_id','Choose an available venue.');}
            }else{
                $name=EventFields::text($input,'new_venue_name',120,true);$operation=hash('sha256','event-venue:'.EventFields::operation($input));$digest=hash('sha256',$name);
                $record=$s->rows('SELECT * FROM setup_operations WHERE organisation_id=? AND operation_key=? FOR UPDATE',[$c['org'],$operation])[0]??null;
                if($record){if($record['actor_id']!=$c['actor']['account_id']||!hash_equals($record['payload_digest'],$digest)){throw new FormError('new_venue_name','Venue details changed. Reload before trying again.');}$id=(int)json_decode($record['result_json'],true);$venue=$s->row($c,'external_venues',$id);}
                else{$id=$s->insert('external_venues',['organisation_id'=>$c['org'],'name'=>$name,'profile_json'=>json_encode(RecordFields::validate('venue',[]),JSON_THROW_ON_ERROR)]);$venue=['name'=>$name];$s->sql('INSERT INTO setup_operations(organisation_id,operation_key,actor_id,payload_digest,result_json) VALUES (?,?,?,?,?)',[$c['org'],$operation,$c['actor']['account_id'],$digest,json_encode($id,JSON_THROW_ON_ERROR)]);$s->audit($c,'create','venue',$id);}
            }
            $input['external_venue_id']=$id;
            $input['location_id']=$old&&$old['external_venue_id']==$id?$old['location_id']:null;
        }
        if($old&&!empty($old['block_id'])&&($old['location_id']!=($input['location_id']??null)||$old['external_venue_id']!=($input['external_venue_id']??null))){throw new FormError('venue_choice','This event already has a facility booking. Keep this venue, or update that booking before changing venues.');}
        $input['venue_name']=$venue['name'];
        // Private location/address profiles are deliberately never copied to public fields.
        return $input;
    }

    public function activity(array $c,array $input,?array $old):?int
    {
        $s=$this->events;if($old&&$old['activity_id']!==null){$s->row($c,'organisation_activities',(int)$old['activity_id']);return (int)$old['activity_id'];}
        if(!array_key_exists('venue_choice',$input)){return EventFields::id($input,'activity_id');}
        $kind=EventFields::choice($input,'kind',['competition','clinic','lesson','group','activity'],'competition');
        $types=in_array($kind,['lesson','clinic','group'],true)?['instructor','club','venue','livery']:['club','venue','livery','instructor'];
        $rows=$s->rows("SELECT a.id,a.type FROM organisation_activities a WHERE a.organisation_id=? AND a.state<>'archived' ORDER BY EXISTS(SELECT 1 FROM activity_locations x WHERE x.organisation_id=a.organisation_id AND x.activity_id=a.id AND x.location_id=?) DESC,a.id",[$c['org'],$input['location_id']??null]);
        foreach($types as $type){foreach($rows as $row){if($row['type']===$type){return (int)$row['id'];}}}return null;
    }
}

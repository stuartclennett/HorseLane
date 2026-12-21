<?php use HorseLane\Support\Html as H;
$choice=$values['venue_choice'];$choices=['own'=>'One of our venues'];if($data['can_manage']??false){$choices+=['external'=>'An existing external venue','new'=>'Add a new venue'];}if(empty($data['locations'])&&$choice!=='own'){unset($choices['own']);}$venueOptions=[];foreach($data['venues']??[] as $venue){if(!(json_decode($venue['profile_json']??'{}',true)['inactive']??false)||($values['external_venue_id']??null)==$venue['id']){$venueOptions[$venue['id']]=$venue['name'];}}
if(($values['external_venue_id']??null)==='current'){$venueOptions['current']=$row['venue_name'];}
?>
<fieldset class="mb-4" data-event-venue><legend class="h4">Venue</legend>
<?= $this->render('components/event-fields',['fields'=>['venue_choice'=>['Where will this event take place?','select',true,$choices]],'values'=>$values,'fieldErrors'=>$fieldErrors]) ?>
<div data-venue-option="own"><?= $this->render('components/event-fields',['fields'=>['location_id'=>['Venue','select',false,array_column($data['locations']??[],'name','id')]],'values'=>$values,'fieldErrors'=>$fieldErrors]) ?></div>
<div data-venue-option="external"><?= $this->render('components/event-fields',['fields'=>['external_venue_id'=>['Other venue','select',false,$venueOptions]],'values'=>$values,'fieldErrors'=>$fieldErrors]) ?></div>
<div data-venue-option="new"><?= $this->render('components/event-fields',['fields'=>['new_venue_name'=>['Venue name','text']], 'values'=>$values,'fieldErrors'=>$fieldErrors]) ?><p class="form-text">Saved in your venues so you can use it again. Adding a venue does not book its facilities.</p></div>
<details class="mb-3"<?= !empty($values['public_location'])||!empty($values['private_directions'])?' open':'' ?>><summary>Visitor information and directions (optional)</summary>
<?= $this->render('components/event-fields',['fields'=>['public_location'=>['Visitor information','textarea',false,[],'Shown on the public event page.'],'private_directions'=>['Private directions for booked visitors','textarea',false,[],'Only shared with confirmed bookings; keep private home addresses here.']], 'values'=>$values,'fieldErrors'=>$fieldErrors]) ?></details>
<?= $this->render('components/event-fields',['fields'=>['venue_confirmed'=>['The venue is booked or agreed','checkbox']], 'values'=>$values,'fieldErrors'=>$fieldErrors]) ?>
</fieldset>

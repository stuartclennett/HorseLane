<?php
declare(strict_types=1);

// Explicit test-only HTTPS client. Never loads application/dev/demo credentials.
use HorseLane\Database\TestTarget;
require dirname(__DIR__).'/vendor/autoload.php';
$options=getopt('',['config:','ca:','delivery:','logs:']);
$results=[];$clients=[];$fixtureFiles=[];$success=false;$failure=null;
try{
    $pdo=TestTarget::load($options['config']??'')->connect('test');
    $ca=$options['ca']??'';$delivery=realpath($options['delivery']??'');$logs=realpath($options['logs']??'');
    if(!is_file($ca)||$delivery===false||basename($delivery)!=='m2-test-delivery'){throw new RuntimeException('Test transport boundary rejected.');}
    if($logs===false||!preg_match('~/HorseLane/runtime/(?:dev|test)/logs\z~i',str_replace('\\','/',$logs))){throw new RuntimeException('Log boundary rejected.');}
    $logOffsets=[];foreach([...(glob($logs.'/*.log')?:[]),...(glob($logs.'/*.jsonl')?:[]),'C:/wamp64/logs/apache_error.log','C:/wamp64/logs/php_error.log','C:/wamp64/logs/xdebug.log'] as $log){if(is_file($log)&&is_readable($log)){$logOffsets[$log]=filesize($log);}}
    $secrets=[];
    $prefix='m2-http-'.bin2hex(random_bytes(6));$password='Fictional HTTPS password 2033.';
    $auditStart=(int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM identity_audit_events')->fetchColumn();
    $oldBuckets=$pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(PDO::FETCH_COLUMN);
    $check=static function(string $name,bool $value)use(&$results):void{$results[$name]=$value;if(!$value){throw new RuntimeException($name);}};
    $client=static function()use(&$clients){$curl=curl_init();$clients[]=$curl;return $curl;};
    $request=static function($curl,string $host,string $page,?array $body=null,?string $origin=null,?string $method=null)use($ca,$check):array{
        $headers=[];
        curl_setopt_array($curl,[CURLOPT_URL=>'https://'.$host.'.horselane.test/index.php/account/'.$page,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$host.'.horselane.test:443:127.0.0.1'],CURLOPT_CAINFO=>$ca,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_COOKIEFILE=>'',CURLOPT_POST=>$body!==null,CURLOPT_HTTPHEADER=>$body===null?[]:['Origin: '.($origin??'https://'.$host.'.horselane.test')],CURLOPT_HEADERFUNCTION=>static function($c,$line)use(&$headers){$p=explode(':',$line,2);if(count($p)===2){$headers[strtolower(trim($p[0]))][]=trim($p[1]);}return strlen($line);}]);
        if($body!==null){curl_setopt($curl,CURLOPT_POSTFIELDS,http_build_query($body,'','&',PHP_QUERY_RFC3986));}else{curl_setopt($curl,CURLOPT_HTTPGET,true);}
        curl_setopt($curl,CURLOPT_CUSTOMREQUEST,$method);
        $html=curl_exec($curl);if(!is_string($html)){throw new RuntimeException('HTTPS request failed.');}
        $status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);
        if(in_array($host,['my','app'],true)){$check('verified_test_target_'.$host,($headers['x-horselane-environment'][0]??'')==='test');}
        return ['status'=>$status,'html'=>$html,'headers'=>$headers];
    };
    $field=static function(array $response,string $name,?string $form=null):string{
        $dom=new DOMDocument();@$dom->loadHTML($response['html'],LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);$xpath=new DOMXPath($dom);
        $prefix=$form!==null?'//form[@id="'.$form.'"]':'//form';
        $value=$xpath->evaluate('string(('.$prefix.'//input[@name="'.$name.'"] | '.$prefix.'//select[@name="'.$name.'"]/option)[1]/@value)');
        if(!is_string($value)||$value===''){throw new RuntimeException('Expected form field unavailable: '.$name);}return $value;
    };
    $code=static function(string $email,string $purpose)use($delivery,&$fixtureFiles,&$secrets):string{
        foreach(glob($delivery.'/*.json')?:[] as $file){$row=json_decode((string)file_get_contents($file),true);if(($row['recipient']??'')===$email&&($row['purpose']??'')===$purpose){$fixtureFiles[$file]=true;$secrets[]=$row['code'];return $row['code'];}}
        throw new RuntimeException('Private synthetic message unavailable.');
    };
    $post=static function($curl,string $host,string $page,array $body)use($request,$field):array{
        $get=$request($curl,$host,$page);if($get['status']!==200){throw new RuntimeException('GET form unavailable: '.$page);}
        return $request($curl,$host,$page,['_csrf'=>$field($get,'_csrf'),...$body]);
    };
    $owner=$client();$recipient=$client();$email=$prefix.'@m2-fixture.example';$other=$prefix.'-staff@m2-fixture.example';
    $get=$request($owner,'my','register');$check('register_available_without_organisation',$get['status']===200);
    $bad=$request($owner,'my','register',['email'=>$email,'password'=>$password,'name'=>'Fictional HTTPS owner','age'=>'1']);$check('missing_csrf_denied',$bad['status']===403);
    $foreign=$request($owner,'my','register',['_csrf'=>$field($get,'_csrf'),'email'=>$email,'password'=>$password,'name'=>'Fictional HTTPS owner','age'=>'1'],'https://app.horselane.test');$check('sibling_origin_denied',$foreign['status']===403);
    $invalid=$post($owner,'my','register',['email'=>$email,'password'=>$password,'name'=>'','age'=>'1']);$check('accessible_validation_422',$invalid['status']===422&&str_contains($invalid['html'],'data-error-summary')&&str_contains($invalid['html'],'aria-invalid="true"'));
    $check('validation_retains_safe_values',str_contains($invalid['html'],'value="'.$email.'"')&&!str_contains($invalid['html'],'value="'.$password.'"'));
    $register=static function($curl,string $address,string $name)use($post,$request,$code,$password,$check):void{
        $response=$post($curl,'my','register',['email'=>$address,'password'=>$password,'name'=>$name,'age'=>'1']);$check('registration_'.$name,$response['status']===303);
        $response=$post($curl,'my','verify',['email'=>$address,'code'=>$code($address,'registration')]);$check('verification_'.$name,$response['status']===303);
        $response=$post($curl,'my','login',['email'=>$address,'password'=>$password]);$check('login_my_'.$name,$response['status']===303);
        $home=$request($curl,'my','home');$check('standalone_home_'.$name,$home['status']===200&&str_contains($home['html'],'without one'));
        $app=$post($curl,'app','login',['email'=>$address,'password'=>$password]);$check('separate_app_login_'.$name,$app['status']===303);
    };
    $register($owner,$email,'HTTPS owner');
    $query=$pdo->prepare('SELECT COUNT(*) FROM accounts WHERE login_email_key=?');$query->execute([$email]);$check('one_account_across_portals',(int)$query->fetchColumn()===1);
    $page=$request($owner,'app','organisations');$create=['name'=>'M2 HTTPS fictional club','timezone'=>'Europe/London','type'=>'club','operation'=>$field($page,'operation')];
    $result=$request($owner,'app','organisations',['_csrf'=>$field($page,'_csrf'),...$create]);$check('create_club_draft',$result['status']===303);
    $page=$request($owner,'app','organisation');$org=(int)$field($page,'organisation_id');
    $check('premises_free_club',(int)$pdo->query('SELECT COUNT(*) FROM locations WHERE organisation_id='.$org)->fetchColumn()===0);
    $locationBody=['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'location','operation'=>$field($page,'operation','form-location'),'name'=>'M2 HTTPS site one','timezone'=>'Europe/London'];
    $check('location_create',$request($owner,'app','organisation',$locationBody)['status']===303);$check('location_retry',$request($owner,'app','organisation',$locationBody)['status']===303);
    $page=$request($owner,'app','organisation');$location=(int)$field($page,'location_id','form-facilities');
    $facilityBody=['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'facilities','operation'=>$field($page,'operation','form-facilities'),'location_id'=>$location,'type'=>'outdoor_school','quantity'=>'2'];
    $check('facilities_create',$request($owner,'app','organisation',$facilityBody)['status']===303);$check('facilities_retry',$request($owner,'app','organisation',$facilityBody)['status']===303);
    $check('two_individual_facilities',(int)$pdo->query('SELECT COUNT(*) FROM facilities WHERE organisation_id='.$org)->fetchColumn()===2);
    $page=$request($owner,'app','organisation');$facility=(int)$field($page,'facility_id');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'rename-facility','facility_id'=>$facility,'version'=>1,'name'=>'M2 HTTPS named school']);$check('facility_name_editable',$result['status']===303);
    $page=$request($owner,'app','organisation');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'location','operation'=>$field($page,'operation','form-location'),'name'=>'M2 HTTPS site two','timezone'=>'Europe/London']);$check('second_location',$result['status']===303);
    $check('no_automatic_activity_or_subscription',(int)$pdo->query('SELECT COUNT(*) FROM organisation_activities WHERE organisation_id='.$org)->fetchColumn()===1&&(int)$pdo->query('SELECT COUNT(*) FROM activity_entitlements WHERE organisation_id='.$org)->fetchColumn()===0);
    $register($recipient,$other,'HTTPS recipient');
    $page=$request($owner,'app','organisation');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'contact','operation'=>$field($page,'operation','form-contact'),'name'=>'HTTPS contact <script>marker</script>','email'=>'shared@m2-fixture.example','independent'=>'1']);$check('unregistered_contact',$result['status']===303);
    $page=$request($owner,'app','organisation');$check('escaped_contact_name',str_contains($page['html'],'&lt;script&gt;marker&lt;/script&gt;')&&!str_contains($page['html'],'<script>marker</script>'));
    $contact=(int)$field($page,'contact_id','form-invite');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'invite','contact_id'=>$contact,'email'=>$other,'role'=>'location_manager','location_id'=>$location]);$check('invite_private_code',$result['status']===303);
    $invitationCode=$code($other,'invitation');$result=$post($recipient,'my','invitation',['action'=>'review','code'=>$invitationCode]);$check('invitation_review',$result['status']===303);
    $offer=$request($recipient,'my','invitation');$check('invitation_scope_visible_without_code',str_contains($offer['html'],'Location manager')&&str_contains($offer['html'],'M2 HTTPS site one')&&!str_contains($offer['html'],$invitationCode));
    $result=$request($recipient,'my','invitation',['_csrf'=>$field($offer,'_csrf'),'action'=>'consent','invitation_id'=>$field($offer,'invitation_id'),'link_consent'=>'1','grant_consent'=>'1']);$check('two_party_consent',$result['status']===303);
    $query=$pdo->prepare('SELECT COUNT(*) FROM contact_links WHERE organisation_id=?');$query->execute([$org]);$check('no_link_before_confirmation',(int)$query->fetchColumn()===0);
    $page=$request($owner,'app','organisation');$invitation=(int)$field($page,'invitation_id');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'confirm','invitation_id'=>$invitation,'evidence'=>'1']);$check('issuer_confirmation',$result['status']===303);
    $page=$request($recipient,'app','organisations');$result=$request($recipient,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'select']);$check('scoped_staff_context',$result['status']===303);
    $page=$request($recipient,'app','organisation');$staffCsrf=$field($page,'_csrf');$check('location_scope_projection',str_contains($page['html'],'M2 HTTPS site one')&&!str_contains($page['html'],'M2 HTTPS site two'));
    $otherSite=(int)$pdo->query('SELECT MAX(id) FROM locations WHERE organisation_id='.$org)->fetchColumn();
    $result=$request($recipient,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'facilities','location_id'=>$otherSite,'type'=>'outdoor_school','quantity'=>'1','operation'=>bin2hex(random_bytes(16))]);$check('forged_location_denied',$result['status']===403);
    $page=$request($owner,'app','organisation');$assignment=(int)$field($page,'assignment_id');$result=$request($owner,'app','organisation',['_csrf'=>$field($page,'_csrf'),'organisation_id'=>$org,'action'=>'revoke','assignment_id'=>$assignment]);$check('staff_revoke',$result['status']===303);
    $result=$request($recipient,'app','organisation',['_csrf'=>$staffCsrf,'organisation_id'=>$org,'action'=>'facilities','location_id'=>$location,'type'=>'outdoor_school','quantity'=>'1','operation'=>bin2hex(random_bytes(16))]);$check('existing_session_revocation',$result['status']===403);
    $home=$request($recipient,'my','home');$check('personal_link_survives_staff_revocation',$home['status']===200&&str_contains($home['html'],'M2 HTTPS fictional club'));
    $result=$post($recipient,'my','recovery',['email'=>$other]);$check('recovery_fixed_page',$result['status']===303);
    $replacement='Different fictional HTTPS password 2033.';$secrets[]=$replacement;
    $result=$post($recipient,'my','reset',['email'=>$other,'code'=>$code($other,'recovery'),'password'=>$replacement]);$check('password_reset_fixed_page',$result['status']===303);
    $result=$request($recipient,'app','home');$check('reset_revokes_sibling_session',$result['status']===303);
    $result=$post($recipient,'my','login',['email'=>$other,'password'=>$replacement]);$check('reset_requires_new_login',$result['status']===303);
    $new=$prefix.'-new@m2-fixture.example';$query=$pdo->prepare('SELECT id FROM accounts WHERE login_email_key=?');$query->execute([$email]);$oldId=(int)$query->fetchColumn();
    $result=$post($owner,'my','email',['email'=>$new,'current_password'=>$password]);$check('email_change_request',$result['status']===303);
    $result=$post($owner,'my','email-confirm',['code'=>$code($new,'email-change'),'current_password'=>$password]);$check('email_change_verification',$result['status']===303);
    $query->execute([$new]);$check('email_change_preserves_account',(int)$query->fetchColumn()===$oldId);
    $result=$request($owner,'app','home');$check('email_change_revokes_other_portal',$result['status']===303);
    $result=$post($owner,'my','login',['email'=>$new,'password'=>$password]);$check('verified_email_login',$result['status']===303);
    $cookieLines=curl_getinfo($owner,CURLINFO_COOKIELIST);$check('native_host_sessions_separate',count(array_filter($cookieLines,fn($line)=>str_contains($line,'__Host-hl-')))===2);
    $anonymous=$client();
    foreach(['my','app'] as $surface){foreach(['register','verify','login','home','recovery','reset','password','email','email-confirm','logout','organisations','organisation','invitation'] as $page){
        $response=$request($anonymous,$surface,$page);$expected=in_array($page,['register','verify','login','recovery','reset'],true)?200:303;
        $check('anonymous_'.$surface.'_'.$page,$response['status']===$expected);
        $check('method_'.$surface.'_'.$page,$request($anonymous,$surface,$page,null,null,'DELETE')['status']===405);
    }}
    foreach(['admin','book'] as $surface){$check('ordinary_account_denied_'.$surface,$request($anonymous,$surface,'login')['status']===403);}
    $parallel=[];$multi=curl_multi_init();
    try{
        for($i=0;$i<2;$i++){$curl=$client();$get=$request($curl,'my','login');$body=['_csrf'=>$field($get,'_csrf'),'email'=>$new,'password'=>$password];curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_CUSTOMREQUEST=>null,CURLOPT_HTTPHEADER=>['Origin: https://my.horselane.test'],CURLOPT_POSTFIELDS=>http_build_query($body,'','&',PHP_QUERY_RFC3986)]);$parallel[]=$curl;curl_multi_add_handle($multi,$curl);}
        do{$state=curl_multi_exec($multi,$running);if($running){curl_multi_select($multi,0.2);}}while($running&&$state===CURLM_OK);
        foreach($parallel as $i=>$curl){$check('concurrent_web_argon_login_'.$i,curl_getinfo($curl,CURLINFO_RESPONSE_CODE)===303&&is_string(curl_multi_getcontent($curl)));}
    }finally{foreach($parallel as $curl){curl_multi_remove_handle($multi,$curl);}}
    $secrets[]=$password;$newRecords='';$sinks=0;
    foreach(array_unique([...array_keys($logOffsets),...(glob($logs.'/*.log')?:[]),...(glob($logs.'/*.jsonl')?:[])]) as $log){if(!is_file($log)||!is_readable($log)){continue;}$file=fopen($log,'rb');fseek($file,$logOffsets[$log]??0);$newRecords.=stream_get_contents($file);fclose($file);$sinks++;}
    foreach(array_filter($secrets,fn($value)=>strlen($value)>=15) as $secret){$check('fixed_flow_secrets_absent_from_diagnostics',!str_contains($newRecords,$secret));}
    $check('diagnostic_sinks_observed',$sinks>=8);$check('structured_request_events_present',str_contains($newRecords,'"route":"account"'));
    $success=true;
}catch(Throwable $e){$failure=$e::class===RuntimeException::class?$e->getMessage():'Unexpected M2 verification failure';}
finally{
    if(isset($delivery)&&is_string($delivery)){
        $receipts=[];foreach($clients as $curl){foreach(curl_getinfo($curl,CURLINFO_COOKIELIST)?:[] as $line){$fields=explode("\t",$line);if(count($fields)===7&&in_array($fields[5],['__Host-hl-my','__Host-hl-app'],true)&&preg_match('/\A[a-zA-Z0-9,-]{16,128}\z/D',$fields[6])){$receipts[]=['surface'=>$fields[5]==='__Host-hl-my'?'my':'app','id'=>$fields[6]];}}}
        file_put_contents($delivery.'/session-receipts.json',json_encode($receipts,JSON_THROW_ON_ERROR));
    }
    if(isset($pdo,$prefix)){
        if($pdo->inTransaction()){$pdo->rollBack();}
        $q=$pdo->prepare('SELECT id,person_id FROM accounts WHERE login_email_key LIKE ?');$q->execute([$prefix.'%']);$actors=$q->fetchAll();
        foreach($actors as $actor){$o=$pdo->prepare('SELECT id FROM organisations WHERE created_by=?');$o->execute([$actor['id']]);foreach($o->fetchAll(PDO::FETCH_COLUMN) as $org){$pdo->prepare('UPDATE contacts SET active_link_id=NULL WHERE organisation_id=?')->execute([$org]);foreach(['organisation_audit_events','setup_operations','invitations','contact_links','contacts','assignment_capabilities','organisation_access_assignments','activity_entitlements','activity_locations','facilities','locations','organisation_activities'] as $table){$pdo->prepare('DELETE FROM '.$table.' WHERE organisation_id=?')->execute([$org]);}$pdo->prepare('DELETE FROM organisations WHERE id=?')->execute([$org]);}}
        $pdo->prepare('DELETE FROM identity_audit_events WHERE id>?')->execute([$auditStart]);
        foreach($actors as $actor){foreach(['authentication_sessions','account_challenges'] as $table){$pdo->prepare('DELETE FROM '.$table.' WHERE account_id=?')->execute([$actor['id']]);}$pdo->prepare('DELETE FROM accounts WHERE id=?')->execute([$actor['id']]);$pdo->prepare('DELETE FROM persons WHERE id=?')->execute([$actor['person_id']]);}
        $pdo->prepare('DELETE FROM registration_requests WHERE email_key LIKE ?')->execute([$prefix.'%']);
        foreach($pdo->query('SELECT bucket_key FROM authentication_rate_buckets')->fetchAll(PDO::FETCH_COLUMN) as $key){if(!in_array($key,$oldBuckets,true)){$pdo->prepare('DELETE FROM authentication_rate_buckets WHERE bucket_key=?')->execute([$key]);}}
        foreach(glob($delivery.'/*.json')?:[] as $file){$row=json_decode((string)file_get_contents($file),true);if(str_starts_with($row['recipient']??'',$prefix)){unlink($file);}}
    }
}
echo json_encode(['success'=>$success,'checks'=>$results,'failure'=>$failure],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
exit($success?0:1);

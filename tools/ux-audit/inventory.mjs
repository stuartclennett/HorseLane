// Declarative screen catalogue. IDs name designs, not database records.
// The engine emits this as inventory.json; extend definitions without changing the engine.
export function inventory(){
 const rows=[];
 const add=(id,portal,area,name,path,extra={})=>rows.push({id,designId:id,portal,area,name,path,role:portal==='app'?'owner':portal==='my'?'personal':'anonymous',type:'page',status:'implemented',sources:[],important:false,...extra});
 const account=(p,page,q='')=>`/index.php/account/${page}${q?'?'+q:''}`;
 for(const p of ['my','app']){
  for(const a of ['login','register','verify','recovery','reset'])add(`${p}.auth.${a}`,p,'identity',({login:'Sign in',register:'Create account',verify:'Verify email',recovery:'Recover account',reset:'Reset password'})[a],account(p,a),{role:'anonymous',type:'form',sources:['src/Http/AccountPortal.php','views/account.php'],important:a==='login'});
  for(const a of ['settings','password','email','email-confirm'])add(`${p}.account.${a}`,p,'identity',({settings:'Account settings',password:'Change password',email:'Change sign-in email','email-confirm':'Confirm email change'})[a],account(p,a),{type:'form',sources:['views/account.php']});
  add(`${p}.organisation-chooser`,p,'organisation','Organisation chooser and creation',account(p,'organisations'),{type:'list',sources:['src/Http/AccountPortal.php'],important:true});
 }
 add('my.home','my','personal','Personal home',account('my','home'),{important:true,sources:['views/personal-home.php'],variants:[{id:'many',role:'owner'},{id:'one',role:'single'},{id:'empty',role:'empty'}]});
 add('app.dashboard','app','organisation','Named organisation dashboard',account('app','dashboard','organisation={yard}'),{important:true,sources:['views/organisation-dashboard.php'],variants:[{id:'established'},{id:'new-yard',role:'new-yard',replace:{yard:'new-yard'}},{id:'new-club',role:'new-club',replace:{yard:'new-club'}},{id:'new-venue',role:'new-venue',replace:{yard:'new-venue'}},{id:'club',replace:{yard:'club'}},{id:'restricted-staff',role:'staff',expectedStatus:403}]});
 add('app.organisation.setup','app','organisation','Activities, sites, staff and access',account('app','organisation','organisation={yard}'),{sources:['views/account.php'],important:true});
 add('my.invitation','my','identity','Invitation consent',account('my','invitation'),{type:'form',sources:['views/account.php']});
 const horseModes=['list','detail','locations','location-new','placement','placement-end','sharing','share-new','arrangement','arrangement-end','shared','invitations'];
 for(const mode of horseModes)add(`my.horses.${mode}`,'my','horses',`Horses — ${mode}`,account('my','horses',`view=${mode}${['list','locations','location-new','shared','invitations'].includes(mode)?'':'&id={horse}'}`),{type:['location-new','placement','placement-end','share-new','arrangement','arrangement-end'].includes(mode)?'form':mode==='detail'?'detail':'list',sources:['views/account.php','views/horses.php'],important:['detail','list'].includes(mode)});
 for(const [mode,entity] of [['overview',''],['horses',''],['horse-new',''],['horse','yardHorse'],['packages',''],['package','package'],['package-new',''],['package-edit','package'],['admissions',''],['admit','yardHorse'],['residency','residency'],['transfer','residency'],['depart','residency'],['customers',''],['customer','contact'],['customer-new',''],['customer-invite','contact'],['associations',''],['association-new','yardHorse'],['association','link'],['association-confirm','link']])add(`app.livery.${mode}`,'app','livery',`Livery — ${mode}`,account('app','livery',`organisation={yard}&location={site}&view=${mode}${entity?'&id={'+entity+'}':''}`),{type:/new|edit|admit|transfer|depart|confirm|invite/.test(mode)?'form':/horse$|package$|customer$|residency$|association$/.test(mode)?'detail':'list',sources:['views/livery.php','src/Http/AccountPortal.php'],important:mode==='horses'});
 for(const p of ['my','app']){
  const kinds=p==='my'?['horse','person','personal-location','provider']:['yard-horse','contact','organisation','activity','location','facility','provider','venue'];
  const ids={horse:'horse',person:'', 'personal-location':'personalLocation',provider:'provider','yard-horse':'yardHorse',contact:'contact',organisation:'yard',activity:'activity',location:'site',facility:'facility',venue:'venue'};
  for(const kind of kinds)for(const mode of ['list','detail','new','edit']){
   if((kind==='person'||kind==='organisation')&&['list','new'].includes(mode))continue;
   const context=p==='app'?`&organisation={${kind==='venue'?'club':'yard'}}${['yard-horse','contact','facility','location'].includes(kind)?'&location={site}':''}`:'';
   add(`${p}.records.${kind}.${mode}`,p,'records',`${kind} — ${mode}`,account(p,'records',`kind=${kind}&view=${mode}${['edit','detail'].includes(mode)&&ids[kind]?'&id={'+ids[kind]+'}':''}${context}`),{type:['new','edit'].includes(mode)?'form':mode,sources:['src/Http/RecordPortal.php','views/records.php'],important:kind==='horse'&&mode==='edit'});
  }
  for(const mode of ['categories','category-new'])add(`${p}.records.provider.${mode}`,p,'records',`Provider ${mode}`,account(p,'records',`kind=provider&view=${mode}${p==='app'?'&organisation={yard}':''}`),{type:mode==='categories'?'list':'form',sources:['views/records.php']});
  for(const mode of ['list','new','detail'])add(`${p}.records.admission.${mode}`,p,'livery',`Arrival request — ${mode}`,account(p,'records',`kind=admission&view=${mode}&horse={horse}${mode==='detail'?'&request={admission}':''}${p==='app'?'&organisation={yard}':''}`),{type:mode==='new'?'form':mode,sources:['views/admission-requests.php']});
  for(const section of ['overview','history','documents','cases','due','appointments','calendar','notifications',...(p==='app'?['rota']:[])])add(`${p}.care.${section}`,p,'care',`Health and care — ${section}`,account(p,'care',`section=${section}&horse=${p==='my'?'{horse}':'{yardHorse}'}${p==='app'?'&organisation={yard}&location={site}':''}${section==='calendar'?'&date={today}&calendar_view=week':''}`),{type:section==='calendar'?'calendar':'list',sources:['src/Http/CarePortal.php','views/care.php'],important:['overview','calendar'].includes(section)});
  for(const [kind,section] of [['record','history'],['case','cases'],['due','due'],['document','documents'],['appointment','appointments'],...(p==='app'?[['shift','rota']]:[])])for(const mode of ['new','detail','edit',...(kind==='appointment'?['complete']:[])])add(`${p}.care.${kind}.${mode}`,p,'care',`${kind} — ${mode}`,account(p,'care',`section=${section}&kind=${kind}&view=${mode}&horse=${p==='my'?'{horse}':'{yardHorse}'}${mode!=='new'?'&id={'+(p==='app'?'yard-':'')+kind+'}':''}${mode==='complete'?'&participant={participant}':''}${p==='app'?'&organisation={yard}&location={site}':''}`),{type:mode==='detail'?'detail':'form',sources:['views/care.php','views/care.php']});
  for(const [kind,section] of [['record','history'],['due','due']])for(const category of ['vaccination','farrier','dental','veterinary','worming','worm-test','weight'])add(`${p}.care.${kind}.new.${category}`,p,'care',`${category} ${kind} form`,account(p,'care',`section=${section}&kind=${kind}&view=new&category=${category}&horse=${p==='my'?'{horse}':'{yardHorse}'}${p==='app'?'&organisation={yard}&location={site}':''}`),{designId:`${p}.care.${kind}.new`,type:'form',sources:['views/care.php','src/Care/CareFields.php']});
 }
 for(const mode of ['list','new','edit','detail','remove'])add(`my.diary.${mode}`,'my','diary',`Personal diary — ${mode}`,account('my','diary',`view=${mode}${['edit','detail','remove'].includes(mode)?'&id={diary}':'&horse={horse}'}`),{type:mode==='list'?'list':mode==='detail'?'detail':mode==='remove'?'confirmation':'form',sources:['views/diary.php','views/components/diary-editor.php'],important:true});
 add('my.diary.new.date-expanded','my','diary','Diary writer — expanded date controls',account('my','diary','view=new&horse={horse}'),{designId:'my.diary.new',type:'form',interaction:{click:'[data-diary-date] summary'},sources:['views/components/diary-editor.php']});
 add('my.diary.new.validation','my','diary','Diary writer — validation errors',account('my','diary','view=new&horse={horse}'),{designId:'my.diary.new',type:'error',interaction:{validation:true},sources:['assets/js/horselane.js']});
 add('my.diary.filtered-empty','my','diary','Diary — no matching entries',account('my','diary','horse={horse}&from=2000-01-01&to=2000-01-02'),{designId:'my.diary.list',type:'empty',sources:['views/diary.php']});
 add('my.horses.photo-dialog','my','horses','Horse photograph dialog',account('my','horses','view=detail&id={photoHorse}'),{designId:'my.horses.detail',type:'modal',interaction:{click:'[data-photo-view]'},sources:['assets/js/experience.js']});
 for(const p of ['my','app','book']){
  const path=p==='book'?'/index.php/hire':account(p,'bookings');
  const modes=p==='app'?['list','detail','edit','availability','review','policy','facility','rules','rule','blocks','block','customers','customer']:p==='my'?['list','detail','edit','availability','review']:['list','availability','guest','verify','detail','edit','review'];
  for(const mode of modes){let q=`organisation={yard}&view=${mode}`;
   if(['detail','edit'].includes(mode))q+=p==='book'?'&id={guestBooking}':'&id={booking}';
   if(['availability','review','facility','rules','rule'].includes(mode))q+='&facility={facility}&date={date}';
   if(mode==='review'&&p==='app')q+='&contact={contact}';
   if(mode==='rule')q+='&id={rule}';if(mode==='block')q+='&id={block}';if(mode==='customer')q+='&contact={contact}';
   add(`${p}.bookings.${mode}`,p,'bookings',`Facility hire — ${mode}`,path+'?'+q,{role:p==='book'?(['detail','edit','review'].includes(mode)?'guest':'anonymous'):p==='app'?'owner':'personal',type:['availability'].includes(mode)?'calendar':['list','rules','blocks','customers'].includes(mode)?'list':mode==='detail'?'detail':'form',sources:['src/Http/BookingPortal.php','views/booking.php'],important:['list','availability','detail'].includes(mode),...(mode==='review'?{interaction:{quoteBooking:true}}:p==='book'&&mode==='verify'?{interaction:{prepareGuestChallenge:true}}:{})});
  }
 }
 const sections={events:['list','detail','new','edit'],items:['new','edit'],types:['list','detail','new','edit'],members:['list','detail','new','edit'],teams:['list','detail','new','edit'],instructors:['list','detail','new','edit'],availability:['list'],blocks:['list','new','edit'],messages:['new'],order:['detail'],entry:['edit'],move:['edit'],reserve:['edit'],generate:['new'],'team-member':['new'],attendance:['new'],'club-settings':['edit'],teaching:['list'],'teaching-block':['new'],'teaching-attendance':['detail']};
 const eventIds={events:'event',items:'class',types:'membershipType',members:'membership',teams:'team',instructors:'instructor',blocks:'instructorBlock',order:'order',entry:'entry',move:'entry','teaching-attendance':'entry'};
 for(const [section,modes] of Object.entries(sections))for(const mode of modes){const org=['instructors','availability','blocks','teaching','teaching-block','teaching-attendance'].includes(section)?'tuition':'club';let q=`organisation={${org}}&section=${section}&view=${mode}`;
  if(['detail','edit'].includes(mode)&&eventIds[section])q+='&id={'+eventIds[section]+'}';
  if(['items','reserve','generate','entry','order','move'].includes(section))q+='&event={event}';if(['team-member','attendance'].includes(section))q+='&team={team}';
  add(`app.events.${section}.${mode}`,'app',['types','members','teams','team-member','attendance','club-settings','messages'].includes(section)?'clubs':['instructors','availability','blocks','teaching','teaching-block','teaching-attendance','generate'].includes(section)?'tuition':'events',`${section} — ${mode}`,account('app','events',q),{type:mode==='list'?'list':mode==='detail'?'detail':'form',sources:['src/Http/EventPortal.php','views/events.php','src/Events/EventForms.php'],important:section==='events'});
 }
 for(const p of ['my','book'])for(const [section,mode,extra] of [['events','list',''],['events','detail','&id={event}'],['events','enter','&id={event}'],['events','review','&id={event}'],['personal','list',''],['order','detail','&id={order}'],['participation','detail','&id={entry}'],['join','new',''],...(p==='book'?[['events','guest','&event={event}'],['events','verify','&event={event}']]:[])]){
  const path=p==='book'?'/index.php/events':account(p,'events');
  add(`${p}.events.${section}.${mode}`,p,section==='join'?'clubs':'events',`${section} — ${mode}`,`${path}?organisation={club}&section=${section}&view=${mode}${extra}`,{type:mode==='list'?'list':mode==='detail'?'detail':'form',sources:['src/Http/EventPortal.php','views/events.php'],important:section==='events'});
 }
 for(const view of ['print','export'])add(`app.events.order.${view}`,'app','events',`Running order ${view}`,account('app','events',`organisation={club}&section=order&view=${view}&event={event}`),{type:view==='print'?'report':'download',sources:['views/event-print.php','src/Http/EventPortal.php'],...(view==='export'?{status:'nonvisual',reason:'CSV export is a download, not an HTML screen.'}:{})});
 for(const [id,p,path,status] of [['shared.error.not-found','my','/index.php/does-not-exist',404],['shared.error.denied','my','/index.php/protected',403],['admin.access-denied','admin','/index.php/account/home',403]])add(id,p,'shared',id.replaceAll('.',' '),path,{role:'anonymous',type:'error',expectedStatus:status,sources:['src/Core/Application.php','views/error.php']});
 add('shared.design-system','app','shared','Development-only component reference','/index.php/design-system',{role:'anonymous',type:'reference',sources:['views/reference.php'],important:true});
 add('app.permissions.restricted-settings','app','identity','Restricted staff — organisation overview',account('app','organisation','organisation={yard}'),{role:'reader',type:'page',expectedStatus:200,sources:['src/Http/AccountPortal.php']});
 add('my.diary.carer-denied','my','diary','Carer — another author’s private diary denied',account('my','diary','view=edit&id={diary}'),{role:'carer',type:'error',expectedStatus:403,sources:['src/Http/DiaryPortal.php']});
 add('shared.seasonal-comparison','app','shared','Existing four-season component gallery','/index.php/design-system',{role:'anonymous',type:'reference',sources:['src/View/Experience.php','views/components/experience-reference.php'],interaction:{click:'#experience details summary',scroll:'#experience details'}});
 add('shared.confirmation-dialog','app','shared','Existing confirmation dialog component','/index.php/design-system',{role:'anonymous',type:'modal',sources:['views/reference.php'],interaction:{click:'[data-bs-target="#example-modal"]'}});
 for(const [id,reason] of [['admin.dashboard','Privileged admin activation and MFA remain deliberately gated; no implemented authenticated dashboard.'],['admin.lookup-maintenance','Lookup maintenance UI is not activated.'],['finance.reports','Finance reporting is a later milestone.'],['onboarding.checklists','Onboarding is a future workstream; recommendations only.']])add(id,id.startsWith('admin')?'admin':'app',id.startsWith('admin')?'administration':'future',id,'',{status:'unsupported',reason,type:'unimplemented',role:'anonymous'});
 for(const [id,path,reason] of [['my.diary.pdf',account('my','diary','view=export&horse={horse}'),'Actual PDF response; separate PDF functional tests cover it. No simulated HTML replacement.'],['my.care.document-download',account('my','care','kind=document&view=download&id={document}'),'Private binary attachment download, not an HTML screen.']])add(id,'my','reports',id,path,{type:'download',status:'nonvisual',reason,sources:['src/Http/DiaryPortal.php','src/Http/CarePortal.php']});
 for(const row of rows){
  if(['my.horses.arrangement','my.horses.arrangement-end'].includes(row.id))row.path=row.path.replace('{horse}','{share}');
  if(row.id==='app.records.yard-horse.new'){row.status='unsupported';row.reason='New yard horses use the livery horse-new design; this records route does not implement creation.';}
  if(row.id.startsWith('app.events.teaching'))row.role='staff';
  if(row.id==='app.events.teaching-attendance.detail')row.path=row.path.replace('{entry}','{lessonEntry}');
  if(row.id==='app.events.order.print')row.path=account('app','events','organisation={club}&section=events&view=print&id={event}');
  if(row.portal==='book'&&row.area==='events'){
   if(row.id.endsWith('.guest')||row.id.endsWith('.verify'))row.path=row.path.replace('&event={event}','&id={event}');
   if(row.id.endsWith('.enter')||row.id.endsWith('.review'))row.role='guest';
   if(row.id.includes('.order.')){row.role='guest';row.path=row.path.replace('{order}','{guestOrder}');}
   else if(row.id.includes('.participation.')){row.role='guest';row.path=row.path.replace('{entry}','{guestEntry}');}
   else if(row.id.endsWith('.verify'))row.interaction={prepareGuestChallenge:true};
  }
  if(row.id==='book.events.personal.list'){row.status='unsupported';row.reason='The personal participation collection belongs to the signed-in my portal; the public route is not a separate personal design.';}
  if(row.id.endsWith('.events.review'))row.interaction={quoteEvent:true};
 }
 // M7.5C reference states retain stable design IDs and add significant filter/mobile cases.
 for(const id of ['my.care.calendar','app.care.calendar','app.livery.customers','app.bookings.list','my.bookings.list']){
  const s=rows.find(r=>r.id===id);if(!s)continue;s.sources=[...new Set([...s.sources,'assets/css/collections.css','assets/js/collections.js','views/components/collection-filters.php','views/components/responsive-records.php'])];
  s.sources.push(...(id.includes('.care.')?['src/View/CalendarAgenda.php','views/components/care-calendar.php','views/components/calendar-filters.php']:id.includes('.livery.')?['src/View/CustomerCollection.php','views/components/customers-collection.php']:['src/Booking/BookingService.php','views/components/bookings-collection.php']));
  s.variants=[{id:'default'},{id:'filters-open',interaction:{click:'[data-filter-open]'}},{id:'no-matches',path:s.path+'&q=NoMatchingSyntheticRecord'}];
  if(id==='app.livery.customers')s.variants.push({id:'all-locations',path:account('app','livery','organisation={yard}&view=customers')});
  if(id==='app.bookings.list')s.variants.push({id:'awaiting-approval',path:s.path+'&status=pending'},{id:'restricted-location',role:'staff'});
  if(id.includes('.care.'))s.variants.push({id:'month',path:s.path.replace('calendar_view=week','calendar_view=month')},{id:'agenda',path:s.path.replace('calendar_view=week','calendar_view=agenda')});
  if(id==='app.care.calendar')s.variants.push({id:'all-locations',path:account('app','care','organisation={yard}&section=calendar&calendar_view=week&horse=all&date={today}')});
  if(id==='my.care.calendar')s.variants.push({id:'all-horses',path:account('my','care','section=calendar&calendar_view=week&horse=all&date={today}')});
 }
 add('shared.collections.seasons','app','shared','Compact collection banners — four seasons','/index.php/design-system#shared-collections',{role:'anonymous',important:true,sources:['views/components/collections-reference.php','views/components/collection-banner.php'],interaction:{click:'#shared-collections details summary'}});
 if(new Set(rows.map(r=>r.id)).size!==rows.length)throw Error('Duplicate screen ID');
 return rows;
}
export const viewports={desktop:{width:1440,height:900},tablet:{width:768,height:1024},mobile:{width:390,height:844},small:{width:320,height:740}};

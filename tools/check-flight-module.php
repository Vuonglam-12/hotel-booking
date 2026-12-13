<?php
// Only this module's explicitly requested scenarios. Never run migrations or write fixtures in the application DB.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\Flights\{FlightStore, FlightCatalog, FlightSearch, FlightBooking};
use Carbon\CarbonImmutable as Clock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;

$source = config('database.connections.mysql');
if (!in_array($source['host'], ['127.0.0.1','localhost','::1'], true)) { fwrite(STDERR, "Refusing checks outside local MySQL.\n"); exit(2); }
$worker = ($argv[1] ?? '') === '--worker';
$database = $worker ? ($argv[2] ?? '') : 'hotel_flights_check_'.bin2hex(random_bytes(6));
if (!preg_match('/^hotel_flights_check_[a-f0-9]{12}$/D', $database) || $database === $source['database']) { fwrite(STDERR,"Unsafe check database.\n"); exit(2); }
$cases = []; $stage = 'isolated database setup';
try {
    if (!$worker) DB::connection('mysql')->statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    config(['database.default'=>'mysql','database.connections.mysql.database'=>$database,'database.connections.mysql.url'=>null,'cache.default'=>'array','session.driver'=>'array','mail.default'=>'array']);
    DB::purge('mysql'); DB::reconnect('mysql');
    DB::statement('SET SESSION innodb_lock_wait_timeout = 5');
    if (DB::connection()->getDatabaseName() !== $database) throw new RuntimeException('Isolation guard failed.');
    $catalog = app(FlightCatalog::class); $search = app(FlightSearch::class); $bookings = app(FlightBooking::class);
    $guests = ['adults'=>1,'children'=>0,'infants'=>0];
    $payload = function (array $keys, int $customer = 1) use ($search, $guests) {
        $quote = $search->quote($keys,$guests);
        return ['request_id'=>(string) Str::uuid(),'quote_hash'=>$quote['quote_hash'],'quote_expires_at'=>$quote['expires_at'],'itineraries'=>$keys,'journey_type'=>count($keys)===2?'round-trip':'one-way','cabin'=>'Phổ thông']+$guests+
            ['passengers'=>[['name'=>'Fixture Guest','kind'=>'adults','dob'=>'1990-01-01']],'contact_email'=>'fixture@example.test','contact_phone'=>'0900000000'];
    };
    if ($worker) {
        try { $result=$bookings->hold((int)$argv[4],$payload(['s_'.$argv[3]])); echo isset($result['booking'])?'held':'no-hold'; }
        catch (\Illuminate\Validation\ValidationException) { echo 'unavailable'; }
        exit(0);
    }
    $assert = function (bool $ok, string $name) use (&$cases,&$stage) { $stage=$name; if(!$ok)throw new RuntimeException('Check assertion failed.'); $cases[]=['case'=>$name,'result'=>'pass']; echo 'PASS '.$name.PHP_EOL; };
    $reject = function (callable $work,string $name) use ($assert) { $rejected=false;try{$work();}catch(\Illuminate\Validation\ValidationException|\Symfony\Component\HttpKernel\Exception\HttpException){$rejected=true;} $assert($rejected,$name); };
    Schema::create('customer',function(Blueprint $t){$t->integer('id',true);$t->string('name');$t->string('email')->unique();$t->string('password_hash');$t->string('role')->default('user');});
    foreach([1,2]as$id)DB::table('customer')->insert(['id'=>$id,'name'=>'Fixture '.$id,'email'=>'fixture'.$id.'@example.test','password_hash'=>'unused-isolated-fixture','role'=>'user']);
    (require dirname(__DIR__).'/database/migrations/2026_11_24_000001_create_flight_module.php')->up();
    $fixed=FlightStore::now();Clock::setTestNow($fixed);
    $vn=$catalog->catalog('airlines',['code'=>'VN','name'=>'Vietnam Airlines · ISOLATED TEST FIXTURE','website_url'=>'https://www.vietnamairlines.com','booking_url'=>'https://www.vietnamairlines.com/vn/vi/']);
    $han=$catalog->catalog('airports',['code'=>'HAN','name'=>'Fixture HAN','city'=>'Fixture Hanoi','timezone'=>'Asia/Bangkok']);
    $sgn=$catalog->catalog('airports',['code'=>'SGN','name'=>'Fixture SGN','city'=>'Fixture HCMC','timezone'=>'Asia/Ho_Chi_Minh']);
    $reject(fn()=>$catalog->catalog('airlines',(array)$vn),'airline catalog code cannot be duplicated');
    $reject(fn()=>$catalog->catalog('airports',(array)$han),'airport catalog code cannot be duplicated');
    $reject(fn()=>$catalog->import(['invalid-row'],null),'malformed import row is rejected without a partial write');
    $base=$fixed->setTimezone('Asia/Ho_Chi_Minh')->addDays(2)->startOfDay();
    $fixture=function(string $number,object $from,object $to,string $departure,string $arrival,array $extra=[])use($vn){return array_merge(['airline_id'=>$vn->id,'origin_id'=>$from->id,'destination_id'=>$to->id,'flight_number'=>$number,'departure_local'=>$departure,'arrival_local'=>$arrival,'source_url'=>'https://www.vietnamairlines.com/vn/vi/flightschedule#isolated-synthetic-fixture-not-real-schedule','checked_at'=>FlightStore::now()->toIso8601String(),'status'=>'scheduled','demo_price'=>500000,'demo_capacity'=>12],$extra);};
    $rows=[];
    for($day=0;$day<7;$day++){ $date=$base->addDays($day)->toDateString();$rows[]=$fixture('VN123',$han,$sgn,$date.'T08:00',$date.'T10:00');$rows[]=$fixture('VN124',$sgn,$han,$date.'T14:00',$date.'T16:00'); }
    $catalog->import($rows,null);$assert(DB::table('flight_segments')->count()===14,'one airline / two-way route / seven days imported atomically');
    $reject(fn()=>$catalog->catalog('airlines',array_merge((array)$vn,['code'=>'VV']),$vn->id),'used airline code cannot break linked flights');
    $reject(fn()=>$catalog->catalog('airports',array_merge((array)$han,['code'=>'HNX']),$han->id),'used airport code cannot break linked flights');
    $reject(fn()=>$catalog->save($rows[0]),'duplicate flight identity rejected');
    $count=DB::table('flight_segments')->count();$bad=$fixture('VN125',$han,$sgn,$base->toDateString().'T11:00',$base->toDateString().'T13:00');
    $reject(fn()=>$catalog->import([$bad,$rows[0]],null),'duplicate import rolls back entire batch');$assert(DB::table('flight_segments')->count()===$count,'no partially imported records');
    $reject(fn()=>$catalog->save(array_merge($bad,['source_url'=>'https://example.test/unofficial'])),'unofficial schedule source rejected');
    $reject(fn()=>$catalog->save(array_merge($bad,['checked_at'=>$fixed->addHour()->toIso8601String()])),'source checked time cannot be fabricated in the future');
    $reject(fn()=>$catalog->check(['airline_id'=>$vn->id,'origin_id'=>$han->id,'destination_id'=>$sgn->id,'flight_date'=>$base->toDateString(),'status'=>'no_flights','source_url'=>$rows[0]['source_url'],'checked_at'=>$fixed->toIso8601String()]),'a day with an active flight cannot be marked as no-flight');
    $searchInput=['origin_id'=>$han->id,'destination_id'=>$sgn->id,'departure'=>$base->toDateString(),'journey_type'=>'one-way','cabin'=>'Phổ thông']+$guests;
    $result=$search->search($searchInput);$assert(count($result['outbound']['items'])===1&&count($result['date_strip'])===7,'one-way search and seven-day price strip');
    $unknown=$base->addDays(9)->toDateString();$result=$search->search(array_merge($searchInput,['departure'=>$unknown]));$assert($result['outbound']['state']==='unresearched'&&$result['outbound']['message']==='Chưa có dữ liệu lịch bay','unresearched day differs from verified no-flight day');
    $noDate=$base->addDays(8)->toDateString();$catalog->check(['airline_id'=>$vn->id,'origin_id'=>$han->id,'destination_id'=>$sgn->id,'flight_date'=>$noDate,'status'=>'no_flights','source_url'=>$rows[0]['source_url'],'checked_at'=>$fixed->toIso8601String()]);
    $no=$search->search(array_merge($searchInput,['departure'=>$noDate]));$assert($no['outbound']['coverage'][0]->status==='no_flights','verified no-flight evidence scoped to airline route and date');
    $reverse=$search->direction($sgn->id,$han->id,$noDate,$guests);$assert($reverse['state']==='unresearched','no-flight evidence is not copied to reverse route');
    $out=DB::table('flight_segments')->where('flight_number','VN123')->orderBy('id')->first();$back=DB::table('flight_segments')->where('flight_number','VN124')->orderBy('id')->first();
    $quote=$search->quote(['s_'.$out->id,'s_'.$back->id],$guests);$assert($quote['total']===1000000,'round-trip quote totals both directions');
    $early=$catalog->save($fixture('VN126',$sgn,$han,$base->toDateString().'T09:00',$base->toDateString().'T11:00'))['segment'];
    $reject(fn()=>$search->quote(['s_'.$out->id,'s_'.$early->id],$guests),'return departure must follow outbound arrival in UTC');
    $overnight=$catalog->save($fixture('VN127',$han,$sgn,$base->toDateString().'T23:30',$base->addDay()->toDateString().'T01:30'))['segment'];$night=$search->resolve('s_'.$overnight->id,$guests);$assert($night['duration_minutes']===120,'overnight flight duration uses UTC');
    $hnd=$catalog->catalog('airports',['code'=>'HND','name'=>'Fixture HND','city'=>'Fixture Tokyo','timezone'=>'Asia/Tokyo']);
    $zoned=$catalog->save($fixture('VN128',$han,$hnd,$base->toDateString().'T22:00',$base->addDay()->toDateString().'T03:30'))['segment'];$assert($search->resolve('s_'.$zoned->id,$guests)['duration_minutes']===210,'different airport timezones and midnight crossing');
    $dad=$catalog->catalog('airports',['code'=>'DAD','name'=>'Fixture DAD','city'=>'Fixture Danang','timezone'=>'Asia/Ho_Chi_Minh']);
    $a=$catalog->save($fixture('VN129',$han,$dad,$base->toDateString().'T08:30',$base->toDateString().'T09:30'))['segment'];$b=$catalog->save($fixture('VN130',$dad,$sgn,$base->toDateString().'T10:30',$base->toDateString().'T12:00'))['segment'];
    $composite=$catalog->itinerary(['name'=>'ISOLATED Demo connection fixture','segment_ids'=>[$a->id,$b->id]]);$connection=$search->resolve('i_'.$composite->id,$guests);$assert($connection['stops']===1&&$connection['legs'][1]['layover_before_minutes']===60&&$connection['mode']==='demo','Demo connection preserves leg order and UTC layover');
    $filtered=$search->search($searchInput+['stops'=>1,'sort'=>'duration']);$assert(count($filtered['outbound']['items'])===1&&$filtered['outbound']['items'][0]['key']==='i_'.$composite->id,'stop filter and duration sorting');
    $p=$payload(['s_'.$out->id,'s_'.$back->id]);$held=$bookings->hold(1,$p)['booking'];$assert($held['status']==='held'&&DB::table('flight_segments')->find($out->id)->demo_reserved===1&&DB::table('flight_segments')->find($back->id)->demo_reserved===1,'round-trip hold reserves every leg in one transaction');
    $replay=$bookings->hold(1,$p);$assert($replay['replayed']&&$replay['booking']['id']===$held['id']&&DB::table('flight_segments')->find($out->id)->demo_reserved===1,'hold retry is idempotent');
    $reject(fn()=>$bookings->detail($held['id'],2),'another customer cannot read the booking');
    $paid=$bookings->pay($held['id'],1,(string)Str::uuid());$assert($paid['status']==='confirmed'&&$paid['payment_status']==='succeeded','Demo payment and order statuses are separate');
    $bookings->pay($held['id'],1,(string)Str::uuid());$assert(DB::table('flight_payments')->where('booking_id',$held['id'])->count()===1,'repeated payment cannot double-charge or create another payment');
    $stale=$payload(['s_'.$early->id]);$changed=array_merge($rows[1],['flight_number'=>'VN126','departure_local'=>$base->toDateString().'T09:00','arrival_local'=>$base->toDateString().'T11:00','demo_price'=>650000]);$catalog->save($changed,$early->id);$priceChanged=$bookings->hold(1,$stale);$assert(($priceChanged['price_changed']??false)&&$priceChanged['quote']['total']===650000&&DB::table('flight_segments')->find($early->id)->demo_reserved===0,'changed price requires explicit confirmation before holding');
    $fresh=$payload(['s_'.$early->id]);$catalog->save(array_merge($changed,['source_url'=>$changed['source_url'].'?rechecked=1']),$early->id);$samePrice=$bookings->hold(1,$fresh);$assert(isset($samePrice['booking']),'source metadata-only recheck does not unnecessarily invalidate an unchanged price quote');$bookings->cancel($samePrice['booking']['id'],1);
    $expiry=$bookings->hold(1,$payload(['s_'.$overnight->id]))['booking'];Clock::setTestNow($fixed->addMinutes(11));$reject(fn()=>$bookings->pay($expiry['id'],1,(string)Str::uuid()),'late Demo payment cannot restore an expired hold');$assert(DB::table('flight_bookings')->find($expiry['id'])->status==='expired'&&DB::table('flight_segments')->find($overnight->id)->demo_reserved===0,'expiration releases all seats before rejecting payment');Clock::setTestNow($fixed);
    $holdAffected=$bookings->hold(2,$payload(['s_'.$out->id]))['booking'];$modified=array_merge($rows[0],['departure_local'=>$base->toDateString().'T08:15','arrival_local'=>$base->toDateString().'T10:15']);$update=$catalog->save($modified,$out->id);
    $assert(in_array($held['reference'],$update['affected_bookings'])&&in_array($holdAffected['reference'],$update['affected_bookings']),'Admin time change identifies confirmed and held bookings');
    $confirmed=$bookings->detail($held['id'],1);$assert($confirmed['status']==='confirmed'&&$confirmed['schedule_affected']&&$confirmed['legs'][0]['snapshot']['departure_local']!==$confirmed['legs'][0]['current']['departure_local'],'paid booking retains original snapshot after schedule change');
    $assert(DB::table('flight_bookings')->find($holdAffected['id'])->status==='cancelled'&&DB::table('flight_segments')->find($out->id)->demo_reserved===1,'time change cancels unpaid hold and releases its seats');
    $cancelFlight=$bookings->hold(1,$payload(['s_'.$zoned->id]))['booking'];$catalog->save($fixture('VN128',$han,$hnd,$base->toDateString().'T22:00',$base->addDay()->toDateString().'T03:30',['status'=>'cancelled']),$zoned->id);$assert(DB::table('flight_bookings')->find($cancelFlight['id'])->status==='cancelled'&&DB::table('flight_segments')->find($zoned->id)->demo_reserved===0,'airline cancellation invalidates and releases an unpaid hold');
    $fullPayload=$payload(['i_'.$composite->id]);DB::table('flight_segments')->where('id',$b->id)->update(['demo_capacity'=>0]);$before=DB::table('flight_segments')->find($a->id)->demo_reserved;$reject(fn()=>$bookings->hold(1,$fullPayload),'one sold-out connection leg prevents the entire hold');$assert(DB::table('flight_segments')->find($a->id)->demo_reserved===$before,'failed multi-leg hold does not leak reservations');
    DB::table('flight_segments')->where('id',$b->id)->update(['demo_capacity'=>12]);
    $reject(fn()=>$bookings->hold(1,$payload(['s_'.$early->id,'s_'.$out->id])),'invalid reverse ordering cannot create a round-trip hold');
    $expRound=$bookings->hold(1,$payload(['s_'.$out->id,'s_'.$back->id]))['booking'];
    Clock::setTestNow($fixed->addMinutes(11));$released=$bookings->expire();
    $assert($released>=1&&DB::table('flight_bookings')->find($expRound['id'])->status==='expired'&&DB::table('flight_segments')->find($out->id)->demo_reserved===1&&DB::table('flight_segments')->find($back->id)->demo_reserved===1,'scheduler expiration returns seats on both directions and preserves confirmed seats');Clock::setTestNow($fixed);
    $delayed=$catalog->save($fixture('VN132',$han,$sgn,$base->toDateString().'T23:50',$base->addDay()->toDateString().'T01:50'))['segment'];
    $delayHold=$bookings->hold(2,$payload(['s_'.$delayed->id]))['booking'];
    $catalog->save($fixture('VN132',$han,$sgn,$base->addDay()->toDateString().'T00:20',$base->addDay()->toDateString().'T02:20'),$delayed->id);
    $delayedRow=DB::table('flight_segments')->find($delayed->id);
    $assert($delayedRow->flight_date===$base->toDateString()&&$delayedRow->departure_date===$base->addDay()->toDateString()&&DB::table('flight_bookings')->find($delayHold['id'])->status==='cancelled','schedule delay across midnight preserves identity and invalidates held order');
    $shifted=$search->direction($han->id,$sgn->id,$base->addDay()->toDateString(),$guests);
    $assert(collect($shifted['items'])->contains(fn($offer)=>$offer['key']==='s_'.$delayed->id),'rescheduled flight is searchable on its actual new local departure date');
    $reject(fn()=>$catalog->save($fixture('VN132',$han,$sgn,$base->toDateString().'T23:50',$base->addDay()->toDateString().'T01:50')),'rescheduling does not permit reimporting the original identity as a duplicate');
    $reject(fn()=>FlightStore::localUtc('2026-11-01T01:30','America/New_York','time'),'ambiguous daylight-saving wall clock requires an explicit offset');
    $assert(FlightStore::localUtc('2026-11-01T01:30-04:00','America/New_York','time')->format('H:i')==='05:30','explicit airport offset resolves daylight-saving ambiguity');
    $akl=$catalog->catalog('airports',['code'=>'AKL','name'=>'Fixture AKL','city'=>'Fixture Auckland','timezone'=>'Pacific/Auckland']);
    $sfo=$catalog->catalog('airports',['code'=>'SFO','name'=>'Fixture SFO','city'=>'Fixture San Francisco','timezone'=>'America/Los_Angeles']);
    $dateLineOut=$catalog->save($fixture('VN134',$akl,$sfo,$base->toDateString().'T00:30',$base->subDay()->toDateString().'T15:00'))['segment'];
    $dateLineIn=$catalog->save($fixture('VN135',$sfo,$akl,$base->subDay()->toDateString().'T17:00',$base->addDay()->toDateString().'T03:00'))['segment'];
    $cross=$search->search(['origin_id'=>$akl->id,'destination_id'=>$sfo->id,'departure'=>$base->toDateString(),'return_date'=>$base->subDay()->toDateString(),'journey_type'=>'round-trip','cabin'=>'Phổ thông']+$guests);
    $assert(count($cross['outbound']['items'])===1&&count($cross['inbound']['items'])===1&&$search->quote(['s_'.$dateLineOut->id,'s_'.$dateLineIn->id],$guests)['total']===1000000,'round-trip validates UTC chronology even when return local date precedes outbound local date');
    $race=$catalog->save($fixture('VN131',$han,$sgn,$base->toDateString().'T18:00',$base->toDateString().'T20:00',['demo_capacity'=>1]))['segment'];
    $stage='concurrent hold workers';$processes=[];
    foreach([1,2]as$customer) {
        $pipes=[];$process=proc_open([PHP_BINARY,__FILE__,'--worker',$database,(string)$race->id,(string)$customer],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,dirname(__DIR__),null,['bypass_shell'=>true]);
        if(!is_resource($process))throw new RuntimeException('Could not start isolated concurrency worker.');fclose($pipes[0]);$processes[]=[$process,$pipes];
    }
    $outputs=[];
    foreach($processes as[$process,$pipes]){$outputs[]=trim(stream_get_contents($pipes[1]));stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($process)!==0)throw new RuntimeException('Concurrency worker failed.');}
    $assert(count(array_filter($outputs,fn($value)=>$value==='held'))===1&&DB::table('flight_segments')->find($race->id)->demo_reserved===1,'simultaneous customers cannot oversell the last Demo seat');
    Schema::create('personal_access_tokens',function(Blueprint $t){$t->id();$t->morphs('tokenable');$t->string('name');$t->string('token',64)->unique();$t->text('abilities')->nullable();$t->timestamp('last_used_at')->nullable();$t->timestamp('expires_at')->nullable();$t->timestamps();});
    DB::table('customer')->insert(['id'=>3,'name'=>'Fixture Admin','email'=>'fixture-admin@example.test','password_hash'=>'unused-isolated-fixture','role'=>'admin']);
    $customerToken=App\Models\Customer::find(1)->createToken('customer_token',['*'])->plainTextToken;
    $secondToken=App\Models\Customer::find(2)->createToken('customer_token',['*'])->plainTextToken;
    $adminToken=App\Models\Customer::find(3)->createToken('admin_token',['admin'])->plainTextToken;
    $http=function(string $path,?string $token=null){\Illuminate\Support\Facades\Auth::forgetGuards();$request=Illuminate\Http\Request::create('http://localhost'.$path,'GET',[],[],[],['HTTP_ACCEPT'=>'application/json']);if($token)$request->headers->set('Authorization','Bearer '.$token);return app(Illuminate\Contracts\Http\Kernel::class)->handle($request);};
    $assert($http('/api/admin/flights')->getStatusCode()===401,'Admin endpoints require authentication');
    $assert($http('/api/admin/flights',$customerToken)->getStatusCode()===403,'customer token cannot access flight Admin');
    $assert($http('/api/admin/flights',$adminToken)->getStatusCode()===200,'verified Admin token can manage flights');
    $assert($http('/api/flights/bookings/'.$held['id'],$secondToken)->getStatusCode()===404,'HTTP ownership guard prevents another customer reading an order');
    $assert($http('/api/flights/bookings/'.$held['id'],$customerToken)->getStatusCode()===200,'owner can read the confirmed Demo order');
    Clock::setTestNow();
    $report=['checked_at'=>gmdate('c'),'database'=>$database,'isolation'=>'separate local MySQL, synthetic fixtures only; not official schedules','cases'=>$cases,'passed'=>count($cases),'failure'=>null];
    file_put_contents(dirname(__DIR__).'/storage/app/flight-check-results.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    echo 'Completed '.count($cases).' module checks in isolated MySQL '.$database.PHP_EOL;
} catch (\Throwable $error) {
    Clock::setTestNow();
    $message=$error instanceof \Illuminate\Validation\ValidationException?collect($error->errors())->flatten()->first():'Scenario stopped: '.get_class($error).' at '.$error->getLine();
    echo 'FAIL '.$stage.': '.$message.PHP_EOL;
    $report=['database'=>$database,'isolation'=>'separate local MySQL, synthetic fixtures only; not official schedules','cases'=>$cases,'failure'=>['stage'=>$stage,'message'=>$message]];
    if(!$worker)file_put_contents(dirname(__DIR__).'/storage/app/flight-check-results.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    exit(1);
}

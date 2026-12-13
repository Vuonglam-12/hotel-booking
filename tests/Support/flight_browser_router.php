<?php
require dirname(__DIR__, 2).'/vendor/autoload.php';
$report = json_decode(file_get_contents(dirname(__DIR__, 2).'/storage/app/flight-check-results.json'), true, 512, JSON_THROW_ON_ERROR);
if (!array_key_exists('failure', $report) || $report['failure'] !== null || !preg_match('/^hotel_flights_check_[a-f0-9]{12}$/D', $report['database'] ?? '') || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) { http_response_code(403); exit; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$public = realpath(dirname(__DIR__, 2).'/public'); $asset = realpath($public.'/'.rawurldecode($path));
if ($asset && str_starts_with($asset, $public.DIRECTORY_SEPARATOR) && preg_match('/\.(css|js|svg|png|jpe?g|webp|ico|woff2?|ttf)$/i', $asset)) { header('Content-Type: '.mime_content_type($asset)); if(str_ends_with($asset,'.js'))header('Content-Type: text/javascript'); if(str_ends_with($asset,'.css'))header('Content-Type: text/css'); readfile($asset); exit; }
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class); $kernel->bootstrap();
if (config('database.connections.mysql.database') === $report['database']) throw new RuntimeException('Fixture DB unexpectedly matches application DB.');
config(['database.default'=>'mysql','database.connections.mysql.database'=>$report['database'],'database.connections.mysql.url'=>null,'cache.default'=>'array','session.driver'=>'array','mail.default'=>'array','app.url'=>'http://'.$_SERVER['HTTP_HOST']]);
Illuminate\Support\Facades\DB::purge('mysql');
if ($path === '/__flight/health') { header('Content-Type: application/json'); echo json_encode(['isolated'=>true,'base_date'=>Illuminate\Support\Facades\DB::table('flight_segments')->min('flight_date')]); exit; }
if ($path === '/__flight/session') {
    header('Content-Type: application/json');header('Cache-Control: no-store');
    $user=App\Models\Customer::find(2);$admin=App\Models\Customer::find(3);
    echo json_encode(['user'=>['id'=>$user->id,'name'=>$user->name,'email'=>$user->email,'role'=>'user'],'token'=>$user->createToken('customer_token',['*'])->plainTextToken,'admin_token'=>$admin->createToken('admin_token',['admin'])->plainTextToken]);exit;
}
// Unrelated hotel dashboard/notification tables are deliberately absent in this isolated fixture.
if ($path === '/api/admin/dashboard') { header('Content-Type: application/json');echo '{"pending_bookings":0,"pending_reviews":0}';exit; }
if (str_starts_with($path, '/api/notifications')) { header('Content-Type: application/json');echo '{"data":[],"unread_count":0}';exit; }
if ($path === '/api/me') { header('Content-Type: application/json');echo json_encode(['id'=>2,'name'=>'Fixture 2','email'=>'fixture2@example.test','role'=>'user']);exit; }
$request=Illuminate\Http\Request::capture();$response=$kernel->handle($request);$response->send();$kernel->terminate($request,$response);

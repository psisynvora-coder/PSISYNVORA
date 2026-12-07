<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\StudentPlacement;
use Illuminate\Http\Request;
use App\Http\Controllers\AdminController;

$admin = User::where('role', 'admin')->first();
auth()->login($admin);
$controller = app(AdminController::class);

echo "1. Menjalankan Perhitungan SAW untuk Group 61 (Elementary Level 1 Malam)..." . PHP_EOL;
$calcReq = Request::create(route('admin.saw.calculate'), 'POST', ['class_group_id' => 61]);
$controller->calculateSaw($calcReq);

echo "2. Menempatkan Joko Susilo setelah perhitungan SAW..." . PHP_EOL;
$req61 = Request::create(route('admin.placements.store'), 'POST', [
    'candidate_student_id' => 12,
    'class_group_id' => 61,
]);

$response = $controller->storePlacement($req61);
$session = session()->all();

if (isset($session['errors'])) {
    echo "FAILED with error: " . $session['errors']->first('error') . PHP_EOL;
} else if (isset($session['success'])) {
    echo "SUCCESS: " . $session['success'] . PHP_EOL;
    $plc = StudentPlacement::where('candidate_student_id', 12)->first();
    echo "Placement in DB: ID {$plc->id}, Group {$plc->class_group_id}, Notes: {$plc->notes}" . PHP_EOL;
    
    // Clean up placement for Joko so test state remains clean
    $plc->delete();
    CandidateStudent::find(12)->update(['status' => 'menunggu']);
    echo "Test placement cleaned up successfully." . PHP_EOL;
} else {
    echo "UNKNOWN RESPONSE" . PHP_EOL;
}

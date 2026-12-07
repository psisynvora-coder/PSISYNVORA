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

echo "Testing placement of Bima Saputra (ID: 5, Jalur Owner) into Group 2 (Elementary Level 1 Sore A)..." . PHP_EOL;
$req2 = Request::create(route('admin.placements.store'), 'POST', [
    'candidate_student_id' => 5,
    'class_group_id' => 2,
]);

$response = $controller->storePlacement($req2);
$session = session()->all();

if (isset($session['errors'])) {
    echo "FAILED with error: " . $session['errors']->first('error') . PHP_EOL;
} else if (isset($session['success'])) {
    echo "SUCCESS: " . $session['success'] . PHP_EOL;
    $plc = StudentPlacement::where('candidate_student_id', 5)->first();
    echo "Placement in DB: ID {$plc->id}, Group {$plc->class_group_id}, Notes: {$plc->notes}" . PHP_EOL;
    
    // Clean up placement for Bima so test state remains clean
    $plc->delete();
    CandidateStudent::find(5)->update(['status' => 'menunggu']);
    echo "Test placement cleaned up successfully." . PHP_EOL;
} else {
    echo "UNKNOWN RESPONSE" . PHP_EOL;
}

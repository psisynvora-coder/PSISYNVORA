<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use Illuminate\Http\Request;
use App\Http\Controllers\AdminController;

$admin = User::where('role', 'admin')->first();
auth()->login($admin);

$controller = app(AdminController::class);

echo "Testing placement of Rizky Maulana (ID: 2) into Group 1 (Children Level 1 Sore B)..." . PHP_EOL;
$req1 = Request::create(route('admin.placements.store'), 'POST', [
    'candidate_student_id' => 2,
    'class_group_id' => 1,
]);

$response = $controller->storePlacement($req1);
$session = session()->all();

if (isset($session['errors'])) {
    echo "FAILED with error: " . $session['errors']->first('error') . PHP_EOL;
} else if (isset($session['success'])) {
    echo "SUCCESS: " . $session['success'] . PHP_EOL;
} else {
    echo "UNKNOWN RESPONSE" . PHP_EOL;
}

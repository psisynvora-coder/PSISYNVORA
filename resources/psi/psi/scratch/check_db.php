<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CandidateStudent;
use App\Models\WaitingList;
use App\Models\ClassGroup;
use App\Models\StudentPlacement;

echo "=== CANDIDATES ===\n";
foreach (CandidateStudent::all() as $c) {
    echo "ID: {$c->id} | Reg: {$c->registration_number} | Name: {$c->name} | Exp: {$c->has_course_experience} | Status: {$c->status} | Level: {$c->target_level_id} | Slot: {$c->preferred_schedule_id}\n";
}

echo "\n=== PLACEMENTS ===\n";
foreach (StudentPlacement::all() as $p) {
    echo "ID: {$p->id} | Cand: {$p->candidate_student_id} | Group: {$p->class_group_id}\n";
}

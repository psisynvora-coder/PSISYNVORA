<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\ScheduleSlot;
use App\Models\ClassGroup;
use App\Models\CandidateStudent;
use App\Models\WaitingList;
use App\Models\StudentPlacement;
use App\Models\SawCalculation;
use App\Models\SawScore;

echo "=== SCHEDULE SLOTS ===" . PHP_EOL;
foreach (ScheduleSlot::all() as $s) {
    echo "ID: {$s->id} | Days: {$s->days} | Time: {$s->time_start}-{$s->time_end} | Label: {$s->label}" . PHP_EOL;
}

echo PHP_EOL . "=== CLASS GROUPS ===" . PHP_EOL;
foreach (ClassGroup::with(['level', 'scheduleSlot'])->get() as $g) {
    $shift = $g->is_malam ? 'MALAM' : 'SORE';
    echo "ID: {$g->id} | Name: {$g->name} | Level: {$g->level?->name} (ID: {$g->level_id}) | Slot ID: {$g->schedule_slot_id} ({$g->scheduleSlot?->label}) | Shift: {$shift} | Open: " . ($g->is_open ? 'Ya' : 'Tdk') . PHP_EOL;
}

echo PHP_EOL . "=== CANDIDATE STUDENTS ===" . PHP_EOL;
foreach (CandidateStudent::with(['targetLevel', 'preferredSchedule', 'waitingList', 'placement.classGroup'])->get() as $c) {
    $shift = $c->is_malam ? 'MALAM' : 'SORE';
    $wl = $c->waitingList ? "WL Slot: {$c->waitingList->schedule_slot_id}, Status: {$c->waitingList->status}" : "No WL";
    $plc = $c->placement ? "Placed in Group {$c->placement->class_group_id} ({$c->placement->classGroup?->name})" : "Not Placed";
    echo "ID: {$c->id} | Reg: {$c->registration_number} | Name: {$c->name} | Exp: " . ($c->has_course_experience ? 'Ya' : 'Tdk') . " | TargetLevel: {$c->targetLevel?->name} (ID: {$c->target_level_id}) | PrefSlot: {$c->preferred_schedule_id} ({$c->preferredSchedule?->label}) | Shift: {$shift} | Status: {$c->status} | {$wl} | {$plc}" . PHP_EOL;
}

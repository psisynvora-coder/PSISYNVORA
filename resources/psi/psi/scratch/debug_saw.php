<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\CandidateStudent;
use App\Models\ClassGroup;
use App\Models\ScheduleSlot;

$group = ClassGroup::find(2);
echo "Group: {$group->name} | Level: {$group->level_id} | is_malam: " . ($group->is_malam ? '1':'0') . "\n";
echo "Slots remaining: {$group->remaining_slots}\n";

$malamSlotIds = ScheduleSlot::where('time_start', '>=', '18.00')->pluck('id')->toArray() ?: [3, 6];
$soreSlotIds = ScheduleSlot::where('time_start', '<', '18.00')->pluck('id')->toArray() ?: [1, 2, 4, 5];
$targetSlotIds = $group->is_malam ? $malamSlotIds : $soreSlotIds;
echo "Target slot IDs: " . implode(',', $targetSlotIds) . "\n";

$candidates = CandidateStudent::where('target_level_id', $group->level_id)
    ->where('has_course_experience', false)
    ->where('status', '!=', 'ditempatkan')
    ->whereIn('status', ['menunggu', 'diproses_saw'])
    ->whereDoesntHave('placement')
    ->whereIn('preferred_schedule_id', $targetSlotIds)
    ->whereHas('waitingList', function ($wq) use ($group) {
        $wq->where('level_id', $group->level_id)
           ->where('status', 'menunggu');
    })
    ->get();

echo "Candidates count found: " . $candidates->count() . "\n";
foreach ($candidates as $c) {
    echo "Found: {$c->id} - {$c->name}\n";
}

// Let's check why candidates might be 0
$allGroup2Cands = CandidateStudent::where('target_level_id', $group->level_id)->get();
echo "\nAll candidates with target_level_id = 3 (Elementary 1):\n";
foreach ($allGroup2Cands as $c) {
    echo "ID: {$c->id} | Name: {$c->name} | Exp: {$c->has_course_experience} | Status: {$c->status} | Slot: {$c->preferred_schedule_id} | Has Placement: " . ($c->placement ? 'YES':'NO') . " | WL Status: " . ($c->waitingList ? $c->waitingList->status : 'NO WL') . "\n";
}

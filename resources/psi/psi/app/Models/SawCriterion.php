<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SawCriterion extends Model
{
    use HasFactory;

    protected $table = 'saw_criteria';

    protected $fillable = [
        'code',
        'name',
        'weight',
        'type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'is_active' => 'boolean',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'target_audience',
        'registration_fee',
        'price',
        'price_unit',
        'is_active',
    ];

    protected $casts = [
        'registration_fee' => 'integer',
        'price' => 'integer',
        'is_active' => 'boolean',
    ];

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp. ' . number_format($this->price, 0, ',', '.');
    }

    public function getFormattedRegistrationFeeAttribute(): string
    {
        return 'Rp. ' . number_format($this->registration_fee, 0, ',', '.');
    }
}

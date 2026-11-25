<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class QrisSetting extends Model
{
    protected $fillable = [
        'image_path',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function current(): ?self
    {
        if (!Schema::hasTable('qris_settings')) {
            return null;
        }

        return static::with('updater')->latest('id')->first();
    }

    public function hasImageFile(): bool
    {
        return !empty($this->image_path) && Storage::disk('public')->exists($this->image_path);
    }

    public function isAvailableForStudents(): bool
    {
        return (bool) $this->is_active && $this->hasImageFile();
    }
}

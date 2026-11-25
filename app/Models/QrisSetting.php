<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class QrisSetting extends Model
{
    public const DEFAULT_IMAGE_PATH = 'qris/qris-iec-resmi.jpg';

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
        $hasTable = Schema::hasTable('qris_settings');
        $setting = $hasTable ? static::with('updater')->latest('id')->first() : null;

        if ($setting) {
            return $setting;
        }

        // Jika belum ada record di database tetapi file QRIS resmi IEC sudah tersedia di storage public,
        // aktifkan otomatis sebagai QRIS resmi default (tetap bisa diganti/dinonaktifkan Admin).
        if (Storage::disk('public')->exists(self::DEFAULT_IMAGE_PATH)) {
            if ($hasTable) {
                return static::create([
                    'image_path' => self::DEFAULT_IMAGE_PATH,
                    'is_active' => true,
                    'updated_by' => null,
                ]);
            }

            return new static([
                'image_path' => self::DEFAULT_IMAGE_PATH,
                'is_active' => true,
            ]);
        }

        return null;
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

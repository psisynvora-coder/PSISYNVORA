<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RekeningResmi extends Model
{
    protected $table = 'rekening_resmis';

    protected $fillable = [
        'nama_bank',
        'nama_pemilik',
        'nomor_rekening',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'updated_by' => 'integer',
    ];

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Mengambil informasi rekening resmi aktif (prioritas dari database yang dikelola Owner,
     * fallback ke config/iec_payment.php bila belum ada catatan di database).
     */
    public static function activeBankSettings(): array
    {
        if (Schema::hasTable('rekening_resmis')) {
            $active = self::where('is_active', true)->latest('id')->first();
            if ($active) {
                return [
                    'name' => $active->nama_bank,
                    'account_holder' => $active->nama_pemilik,
                    'account_number' => $active->nomor_rekening,
                ];
            }
        }

        return config('iec_payment.bank', []);
    }
}

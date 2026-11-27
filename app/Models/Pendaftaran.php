<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendaftaran extends Model
{
    protected $fillable = [
        'siswa_id',
        'jenjang_pendidikan',
        'riwayat_kursus',
        'level_id',
        'jadwal_id',
        'kelas_id',
        'penempatan_oleh_owner',
        'penempatan_at',
        'status_pembayaran',
        'metode_pembayaran',
        'nominal_dp',
        'bukti_pembayaran',
        'catatan_pembayaran',
        'verified_at',
        'verified_by',
        'tgl_daftar',
        'status',
    ];

    protected $casts = [
        'penempatan_oleh_owner' => 'boolean',
        'penempatan_at' => 'datetime',
        'nominal_dp' => 'integer',
        'verified_at' => 'datetime',
        'verified_by' => 'integer',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function waitingList()
    {
        return $this->hasOne(WaitingList::class);
    }

    public function penawaranJadwals()
    {
        return $this->hasMany(PenawaranJadwal::class)->orderBy('urutan_penawaran')->orderBy('id');
    }

    public function latestPenawaranJadwal()
    {
        return $this->hasOne(PenawaranJadwal::class)->latestOfMany('id');
    }

    public function pembayaranTransaksis()
    {
        return $this->hasMany(PembayaranTransaksi::class)->orderBy('id');
    }
}

@extends('layouts.dashboard')

@section('title', 'Riwayat Notifikasi WhatsApp — Admin IEC')
@section('role_label', 'Admin IEC')

@section('sidebar')
    @include('partials.sidebar-admin')
@endsection

@section('content')
    <div class="iec-banner d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h1>Riwayat Notifikasi WhatsApp</h1>
            <p>Pantau pengiriman notifikasi resmi WhatsApp IEC (hanya Penempatan Kelas dan Konfirmasi Keikutsertaan).</p>
        </div>
        <span class="badge {{ $integrationConfigured ? 'bg-light text-success' : 'bg-warning text-dark' }} px-3 py-2" style="font-size: 0.8rem;">
            Meta Cloud API: {{ $integrationStatus }}
        </span>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$integrationConfigured)
        <div class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.85rem;">
            <strong>Status Integrasi: Belum Dikonfigurasi.</strong> Kredensial Meta WhatsApp Business Platform Cloud API (<code>WHATSAPP_ACCESS_TOKEN</code> &amp; <code>WHATSAPP_PHONE_NUMBER_ID</code>) belum diisi pada environment server. Sistem tidak melakukan pengiriman palsu.
        </div>
    @endif

    <!-- Search & Filter Bar -->
    <form method="GET" action="{{ route('admin.riwayat-whatsapp') }}" class="row g-2 align-items-center mb-3">
        <div class="col-md-3">
            <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama atau nomor WA">
        </div>
        <div class="col-md-3">
            <select name="jenis" class="form-select iec-select">
                <option value="">Semua jenis (2 jenis)</option>
                <option value="penempatan_kelas" {{ $jenisFilter === 'penempatan_kelas' ? 'selected' : '' }}>Penempatan Kelas</option>
                <option value="konfirmasi_keikutsertaan" {{ $jenisFilter === 'konfirmasi_keikutsertaan' ? 'selected' : '' }}>Konfirmasi Keikutsertaan</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select iec-select">
                <option value="">Semua status</option>
                @foreach(['Antrean', 'Sedang diproses', 'Terkirim', 'Diterima', 'Dibaca', 'Gagal'] as $st)
                    <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="tanggal" value="{{ $tanggalFilter }}" class="form-control iec-input">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-iec w-100">Filter</button>
        </div>
    </form>

    <!-- Table -->
    <div class="iec-card">
        <div class="iec-card-title">Daftar Pengiriman Notifikasi WhatsApp ({{ $notifications->count() }})</div>
        <div class="iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Siswa</th>
                        <th>Nomor WhatsApp</th>
                        <th>Jenis Notifikasi</th>
                        <th>Ringkasan Pesan</th>
                        <th>Tanggal &amp; Waktu</th>
                        <th>Status Pengiriman</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $n)
                        <tr>
                            <td class="fw-semibold">{{ $n->siswa ? $n->siswa->nama : '-' }}</td>
                            <td>{{ $n->nomor_tujuan }}</td>
                            <td>
                                <span class="fw-semibold text-iec">{{ $n->jenis_label }}</span>
                            </td>
                            <td style="max-width: 260px; font-size: 0.8rem;">
                                {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $n->isi_pesan), 95) }}
                            </td>
                            <td style="font-size: 0.8rem; white-space: nowrap;">
                                {{ $n->created_at ? $n->created_at->format('d M Y, H:i') : '-' }}
                            </td>
                            <td>
                                @php
                                    $toneClass = match($n->status_pengiriman) {
                                        'Terkirim', 'Diterima', 'Dibaca' => 'text-iec',
                                        'Gagal' => 'text-iec-danger',
                                        default => 'text-iec-amber',
                                    };
                                @endphp
                                <div class="fw-bold {{ $toneClass }}">{{ $n->status_pengiriman }}</div>
                                @if($n->keterangan_kesalahan)
                                    <div class="text-iec-danger mt-1" style="font-size: 0.74rem; max-width: 210px;">
                                        {{ $n->keterangan_kesalahan }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if($n->status_pengiriman === 'Gagal')
                                    <form action="{{ route('admin.riwayat-whatsapp.retry', $n->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.3rem 0.7rem;">
                                            Kirim Ulang
                                        </button>
                                    </form>
                                @else
                                    <span class="text-iec-muted" style="font-size: 0.78rem;">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-iec-muted py-4">
                                Belum ada riwayat pengiriman notifikasi WhatsApp yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

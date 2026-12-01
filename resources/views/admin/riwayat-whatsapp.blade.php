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
        @include('partials.status-badge', [
            'status' => 'Meta Cloud API: ' . $integrationStatus,
            'tone' => $integrationConfigured ? 'green' : 'yellow',
        ])
    </div>

    @include('partials.flash-alerts')

    @if(!$integrationConfigured)
        <div class="alert alert-warning border-0 mb-3" style="border-radius: 10px; font-size: 0.85rem;">
            <strong>Status Integrasi: Belum Dikonfigurasi.</strong> Kredensial Meta WhatsApp Business Platform Cloud API (<code>WHATSAPP_ACCESS_TOKEN</code> &amp; <code>WHATSAPP_PHONE_NUMBER_ID</code>) belum diisi pada environment server. Sistem tidak melakukan pengiriman palsu.
        </div>
    @endif

    <!-- Search & Filter Bar (Satu Baris Rapi: Terapkan & Reset) -->
    <form method="GET" action="{{ route('admin.riwayat-whatsapp') }}" class="iec-filter-bar mb-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="q" value="{{ $search }}" class="form-control iec-input" placeholder="Cari nama atau nomor WA">
            </div>
            <div class="col-md-2">
                <select name="jenis" class="form-select iec-select">
                    <option value="">Semua jenis</option>
                    <option value="penempatan_kelas" {{ $jenisFilter === 'penempatan_kelas' ? 'selected' : '' }}>Penempatan Kelas</option>
                    <option value="konfirmasi_keikutsertaan" {{ $jenisFilter === 'konfirmasi_keikutsertaan' ? 'selected' : '' }}>Konfirmasi Keikutsertaan</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select iec-select">
                    <option value="">Semua status</option>
                    @foreach(['Antrean', 'Sedang diproses', 'Terkirim', 'Diterima', 'Dibaca', 'Dilewati', 'Gagal'] as $st)
                        <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="tanggal" value="{{ $tanggalFilter }}" class="form-control iec-input">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-iec flex-grow-1">
                    <i class="bi bi-funnel me-1" aria-hidden="true"></i>Terapkan
                </button>
                <a href="{{ route('admin.riwayat-whatsapp') }}" class="btn btn-iec-outline">Reset</a>
            </div>
        </div>
    </form>

    <!-- Table -->
    <div class="iec-card">
        <div class="iec-card-title">Daftar Pengiriman Notifikasi WhatsApp ({{ $notifications->count() }})</div>
        <div class="table-responsive iec-table-wrap">
            <table class="iec-table">
                <thead>
                    <tr>
                        <th>Nama Siswa</th>
                        <th class="d-none d-md-table-cell">Nomor WhatsApp</th>
                        <th class="d-none d-md-table-cell">Jenis Notifikasi</th>
                        <th class="d-none d-md-table-cell">Ringkasan Pesan</th>
                        <th class="d-none d-md-table-cell">Tanggal &amp; Waktu</th>
                        <th>Status Pengiriman</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $n)
                        @php
                            $waDetailRows = [
                                ['label' => 'Nama Siswa', 'value' => $n->siswa ? $n->siswa->nama : '-'],
                                ['label' => 'Nomor WhatsApp', 'value' => $n->nomor_tujuan],
                                ['label' => 'Jenis Notifikasi', 'value' => $n->jenis_label],
                                ['label' => 'Ringkasan Pesan', 'value' => preg_replace('/\s+/', ' ', (string) $n->isi_pesan)],
                                ['label' => 'Tanggal & Waktu', 'value' => $n->created_at ? $n->created_at->format('d M Y, H.i') . ' WITA' : '-'],
                                ['label' => 'Status Pengiriman', 'value' => $n->status_pengiriman],
                                ['label' => 'Keterangan Kesalahan', 'value' => $n->keterangan_kesalahan ?: '—'],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $n->siswa ? $n->siswa->nama : '-' }}</div>
                                <div class="text-iec-muted d-md-none" style="font-size: 0.74rem;">{{ $n->jenis_label }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">{{ $n->nomor_tujuan }}</td>
                            <td class="d-none d-md-table-cell">
                                <span class="fw-semibold text-iec">{{ $n->jenis_label }}</span>
                            </td>
                            <td class="d-none d-md-table-cell" style="max-width: 260px; font-size: 0.8rem;">
                                {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $n->isi_pesan), 95) }}
                            </td>
                            <td class="d-none d-md-table-cell" style="font-size: 13px; white-space: nowrap;">
                                {{ $n->created_at ? $n->created_at->format('d M Y, H.i') . ' WITA' : '-' }}
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $n->status_pengiriman, 'size' => 'sm'])
                                @if($n->keterangan_kesalahan)
                                    <div class="{{ $n->status_pengiriman === 'Dilewati' ? 'text-iec-muted' : 'text-iec-danger' }} mt-1 d-none d-md-block" style="font-size: 13px; max-width: 220px;">
                                        {{ $n->keterangan_kesalahan }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-iec-outline iec-mobile-detail-btn d-md-none js-iec-detail"
                                        data-detail-title="Detail Notifikasi WhatsApp"
                                        data-detail-rows='@json($waDetailRows)'
                                    >
                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Lihat
                                    </button>
                                    @php
                                        $waDigits = preg_replace('/[^0-9]/', '', (string) $n->nomor_tujuan);
                                        if (str_starts_with($waDigits, '08')) {
                                            $waDigits = '62' . substr($waDigits, 1);
                                        }
                                        $waUrl = preg_match('/^628[0-9]{7,13}$/', $waDigits)
                                            ? 'https://wa.me/' . $waDigits . '?text=' . rawurlencode((string) $n->isi_pesan)
                                            : null;
                                    @endphp
                                    @if($n->status_pengiriman === 'Gagal')
                                        <form action="{{ route('admin.riwayat-whatsapp.retry', $n->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.3rem 0.7rem;">
                                                Kirim Ulang
                                            </button>
                                        </form>
                                    @endif
                                    @if($waUrl)
                                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-iec-outline" style="font-size: 0.76rem; padding: 0.3rem 0.7rem;" title="Buka pesan di WhatsApp Web / HP">
                                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Buka WA
                                        </a>
                                    @elseif($n->status_pengiriman !== 'Gagal')
                                        <span class="text-iec-muted d-none d-md-inline" style="font-size: 0.78rem;">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="iec-empty-state">
                                    <i class="bi bi-bell" aria-hidden="true"></i>
                                    <p>Belum ada riwayat pengiriman notifikasi WhatsApp yang sesuai filter.</p>
                                    @if($search !== '' || $jenisFilter !== '' || $statusFilter !== '' || $tanggalFilter !== '')
                                        <a href="{{ route('admin.riwayat-whatsapp') }}" class="btn btn-sm btn-iec-outline">Reset Filter</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

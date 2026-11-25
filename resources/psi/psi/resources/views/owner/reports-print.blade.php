<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Operasional IEC - Cetak</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
            background: #fff;
            padding: 2rem;
        }
        .header-logo {
            font-weight: 800;
            color: #0a6b47;
            letter-spacing: -0.5px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <!-- Print Trigger Bar -->
        <div class="no-print d-flex justify-content-between align-items-center mb-4 p-3 bg-light rounded border">
            <div>
                <strong>Laporan Operasional Siap Dicetak</strong>
                <p class="text-muted small mb-0">Klik tombol di samping untuk mencetak atau simpan sebagai PDF.</p>
            </div>
            <div>
                <button onclick="window.print()" class="btn btn-success fw-bold px-4">
                    Cetak / Simpan PDF
                </button>
                <button onclick="window.close()" class="btn btn-outline-secondary ms-2">
                    Tutup
                </button>
            </div>
        </div>

        <!-- Kop Laporan -->
        <div class="border-bottom pb-3 mb-4 d-flex justify-content-between align-items-end">
            <div>
                <h2 class="header-logo mb-1">INTERNATIONAL ENGLISH COURSE (IEC)</h2>
                <h5 class="text-secondary mb-0">Laporan Operasional & Evaluasi Pembukaan Kelas</h5>
            </div>
            <div class="text-end text-muted small">
                <div>Tanggal: {{ date('d F Y') }}</div>
                <div>Waktu: {{ date('H:i') }} WIB</div>
            </div>
        </div>

        <!-- 4 Stat Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-3">
                <div class="border rounded p-3 text-center">
                    <small class="text-muted d-block text-uppercase fw-semibold">Calon Siswa Baru</small>
                    <h3 class="fw-bold text-dark mb-0">{{ $totalCandidates }}</h3>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-3 text-center">
                    <small class="text-muted d-block text-uppercase fw-semibold">Waiting List</small>
                    <h3 class="fw-bold text-dark mb-0">{{ $totalWaiting }}</h3>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-3 text-center">
                    <small class="text-muted d-block text-uppercase fw-semibold">Kelompok Kelas</small>
                    <h3 class="fw-bold text-dark mb-0">{{ $totalGroups }}</h3>
                </div>
            </div>
            <div class="col-3">
                <div class="border rounded p-3 text-center">
                    <small class="text-muted d-block text-uppercase fw-semibold">Kapasitas Maksimal</small>
                    <h3 class="fw-bold text-dark mb-0">{{ $maxCapacity }}</h3>
                </div>
            </div>
        </div>

        <!-- Ringkasan Waiting List -->
        <div class="mb-4">
            <h6 class="fw-bold text-uppercase border-bottom pb-2">Ringkasan Waiting List per Kelompok</h6>
            <table class="table table-bordered table-sm align-middle mt-2">
                <thead class="table-light">
                    <tr>
                        <th>Kelompok Program</th>
                        <th class="text-center" style="width: 150px;">Jumlah Menunggu</th>
                        <th class="text-center" style="width: 200px;">Status Kuota (5–13)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($levelsSummary as $lvl)
                        <tr>
                            <td>{{ $lvl['name'] }} ({{ $lvl['course'] }})</td>
                            <td class="text-center fw-bold">{{ $lvl['waiting_count'] }} siswa</td>
                            <td class="text-center">
                                @if($lvl['waiting_count'] >= 5 && $lvl['waiting_count'] <= 13)
                                    <span class="text-success fw-bold">Memenuhi Syarat</span>
                                @elseif($lvl['waiting_count'] < 5)
                                    <span class="text-muted">Kurang dari Minimal ({{ $lvl['waiting_count'] }}/5)</span>
                                @else
                                    <span class="text-danger fw-bold">Melebihi Kuota</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Detail Kelompok Kelas -->
        <div class="mb-4">
            <h6 class="fw-bold text-uppercase border-bottom pb-2">Rincian Operasional Kelompok Kelas</h6>
            <table class="table table-bordered table-sm align-middle mt-2">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kelompok</th>
                        <th>Jadwal Belajar</th>
                        <th class="text-center">Kapasitas</th>
                        <th class="text-center">Siswa Aktif</th>
                        <th class="text-center">Antrean</th>
                        <th class="text-center">Status Kelas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classGroups as $group)
                        <tr>
                            <td class="fw-bold">{{ $group->code }}</td>
                            <td>{{ $group->name }}</td>
                            <td>{{ $group->scheduleSlot?->day_group }} {{ $group->scheduleSlot?->time_slot }}</td>
                            <td class="text-center">{{ $group->min_capacity }}–{{ $group->max_capacity }}</td>
                            <td class="text-center">{{ $group->enrolled_count }}</td>
                            <td class="text-center fw-bold">{{ $group->waiting_list_count }}</td>
                            <td class="text-center text-capitalize">{{ $group->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Catatan & Tanda Tangan -->
        <div class="row mt-5 pt-4">
            <div class="col-8">
                <h6 class="fw-bold">Catatan Manajemen:</h6>
                <ul class="small text-muted ps-3">
                    <li>Kapasitas maksimal 13 siswa pada setiap kelompok jadwal belajar.</li>
                    <li>Kenaikan dari Level 1 ke Level 2 mensyaratkan kelulusan ujian periode sebelumnya.</li>
                    <li>Evaluasi pembukaan kelas baru wajib mempertimbangkan kuota antrean, status periode, dan pelaksanaan ujian.</li>
                </ul>
            </div>
            <div class="col-4 text-center">
                <p class="mb-5 small text-muted">Disahkan oleh,</p>
                <div class="fw-bold text-dark text-decoration-underline">{{ auth()->user()->name ?? 'Owner IEC' }}</div>
                <small class="text-muted">Owner International English Course</small>
            </div>
        </div>
    </div>
</body>
</html>


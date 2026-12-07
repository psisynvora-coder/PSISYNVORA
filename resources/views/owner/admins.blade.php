@extends('layouts.dashboard')

@section('title', 'Kelola Akun Admin — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner mb-4">
        <h1>Kelola Akun Admin</h1>
        <p>Buat akun Admin IEC dengan email aktif yang unik serta kelola status aktif atau penghapusan akun Admin.</p>
    </div>

    @include('partials.flash-alerts')

    <div class="row g-4 mb-4">
        <!-- Form Buat Akun Admin Baru -->
        <div class="col-lg-5">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-2">Buat Akun Admin Baru</div>
                <p class="text-iec-muted mb-3" style="font-size: 0.83rem;">
                    Setiap akun Admin wajib memiliki alamat email aktif yang unik untuk pemulihan akun mandiri.
                </p>

                <form action="{{ route('owner.admins.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="admin-name" class="form-label iec-label">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" id="admin-name" name="name" value="{{ old('name') }}" class="form-control iec-input @error('name') is-invalid @enderror" placeholder="Contoh: Admin Operasional IEC" required>
                        @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="admin-username" class="form-label iec-label">Username <span class="text-danger">*</span></label>
                        <input type="text" id="admin-username" name="username" value="{{ old('username') }}" class="form-control iec-input @error('username') is-invalid @enderror" placeholder="contoh: admin02" required>
                        @error('username')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="admin-email" class="form-label iec-label">Alamat Email <span class="text-danger">*</span></label>
                        <input type="email" id="admin-email" name="email" value="{{ old('email') }}" class="form-control iec-input @error('email') is-invalid @enderror" placeholder="admin@iec.id" required>
                        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="admin-wa" class="form-label iec-label">No. WhatsApp (Opsional)</label>
                        <input type="text" id="admin-wa" name="no_whatsapp" value="{{ old('no_whatsapp') }}" class="form-control iec-input" placeholder="08xxxxxxxxxx">
                    </div>

                    <div class="mb-3">
                        <label for="admin-password" class="form-label iec-label">Kata Sandi Awal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="admin-password" name="password" class="form-control iec-input @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required autocomplete="new-password">
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="admin-password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="admin-password-confirm" class="form-label iec-label">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" id="admin-password-confirm" name="password_confirmation" class="form-control iec-input" placeholder="Ulangi kata sandi" required autocomplete="new-password">
                            <button type="button" class="btn iec-pw-toggle js-toggle-password" data-target="admin-password-confirm" aria-label="Tampilkan konfirmasi kata sandi" title="Tampilkan konfirmasi kata sandi">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-iec w-100">
                        <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Buat Akun Admin
                    </button>
                </form>
            </div>
        </div>

        <!-- Daftar Akun Admin -->
        <div class="col-lg-7">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Daftar Akun Admin ({{ $admins->count() }})</div>
                <div class="table-responsive iec-table-wrap">
                    <table class="iec-table">
                        <thead>
                            <tr>
                                <th>Admin</th>
                                <th>Email &amp; Status</th>
                                <th>Aksi Akun</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($admins as $adm)
                                @php($isActive = $adm->status === 'aktif')
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $adm->name }}</div>
                                        <div class="text-iec-muted mb-1" style="font-size: 0.78rem;">{{ $adm->username }}</div>
                                        @include('partials.status-badge', [
                                            'status' => $isActive ? 'Akun Aktif' : 'Akun Nonaktif',
                                            'tone' => $isActive ? 'green' : 'red',
                                            'size' => 'sm',
                                        ])
                                    </td>
                                    <td>
                                        <div class="fw-semibold" style="font-size: 0.86rem;">{{ $adm->email ?: 'Belum ada email' }}</div>
                                        <div class="mt-1">
                                            @if($adm->hasVerifiedRecoveryEmail())
                                                @include('partials.status-badge', ['status' => 'Terverifikasi', 'tone' => 'green', 'size' => 'sm'])
                                            @elseif(!empty($adm->email))
                                                @include('partials.status-badge', ['status' => 'Belum Terverifikasi', 'tone' => 'yellow', 'size' => 'sm'])
                                            @else
                                                @include('partials.status-badge', ['status' => 'Belum Tersedia', 'tone' => 'red', 'size' => 'sm'])
                                            @endif
                                        </div>
                                        @if(!empty($adm->pending_email))
                                            <div class="text-iec-muted mt-1" style="font-size: 0.74rem;">
                                                Menunggu verifikasi: <strong>{{ $adm->pending_email }}</strong>
                                            </div>
                                        @endif
                                    </td>
                                    <td style="min-width: 175px;">
                                        <div class="d-flex flex-column gap-2">
                                            <form action="{{ route('owner.admins.status.toggle', $adm->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm w-100 {{ $isActive ? 'btn-iec-outline text-warning-emphasis' : 'btn-iec' }}"
                                                    data-confirm-title="{{ $isActive ? 'Nonaktifkan Akun Admin' : 'Aktifkan Akun Admin' }}"
                                                    data-confirm="{{ $isActive
                                                        ? 'Nonaktifkan akun Admin ' . $adm->name . ' (' . $adm->username . ')? Akun tidak akan bisa login, namun masih bisa diaktifkan kembali nanti.'
                                                        : 'Aktifkan kembali akun Admin ' . $adm->name . ' (' . $adm->username . ') agar dapat login kembali?' }}"
                                                >
                                                    <i class="bi {{ $isActive ? 'bi-person-slash' : 'bi-person-check' }} me-1" aria-hidden="true"></i>
                                                    {{ $isActive ? 'Nonaktifkan Akun' : 'Aktifkan Kembali' }}
                                                </button>
                                            </form>

                                            <form action="{{ route('owner.admins.destroy', $adm->id) }}" method="POST" class="m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-outline-danger w-100"
                                                    data-confirm-title="Hapus Akun Admin Permanen"
                                                    data-confirm="Yakin ingin menghapus akun Admin {{ $adm->name }} ({{ $adm->username }}) secara permanen? Mantan admin tidak akan bisa login lagi ke sistem, sedangkan riwayat transaksi dan verifikasi pembayaran tetap tersimpan aman."
                                                >
                                                    <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus Akun Admin
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-iec-muted py-3">Belum ada akun Admin terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @if($legacyAccountsWithoutEmail->isNotEmpty())
        <div class="iec-card">
            <div class="iec-card-title mb-2">Akun Lama Tanpa Email ({{ $legacyAccountsWithoutEmail->count() }})</div>
            <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
                Akun berikut belum memiliki email terdaftar. Akun tidak dihapus — pemilik akun dapat melengkapi dan memverifikasi email secara mandiri melalui menu <strong>Pengaturan Akun &amp; Email</strong> setelah masuk ke sistem.
            </p>
            <div class="table-responsive iec-table-wrap">
                <table class="iec-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($legacyAccountsWithoutEmail as $legacy)
                            <tr>
                                <td class="fw-semibold">{{ $legacy->name }}</td>
                                <td>{{ $legacy->username }}</td>
                                <td>@include('partials.status-badge', ['status' => 'Perlu Lengkapi Email', 'tone' => 'yellow', 'size' => 'sm'])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

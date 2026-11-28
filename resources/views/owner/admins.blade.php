@extends('layouts.dashboard')

@section('title', 'Kelola Akun Admin — Owner IEC')
@section('role_label', 'Owner')

@section('sidebar')
    @include('partials.sidebar-owner')
@endsection

@section('content')
    <div class="iec-banner mb-4">
        <h1>Kelola Akun Admin</h1>
        <p>Buat akun Admin IEC dengan email wajib yang unik serta kelola pembaruan email Admin melalui proses verifikasi.</p>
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
                        <input type="password" id="admin-password" name="password" class="form-control iec-input @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-4">
                        <label for="admin-password-confirm" class="form-label iec-label">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                        <input type="password" id="admin-password-confirm" name="password_confirmation" class="form-control iec-input" placeholder="Ulangi kata sandi" required>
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
                                <th>Perbarui Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($admins as $adm)
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $adm->name }}</div>
                                        <div class="text-iec-muted" style="font-size: 0.78rem;">{{ $adm->username }}</div>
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
                                    <td>
                                        <form action="{{ route('owner.admins.email.update', $adm->id) }}" method="POST" class="d-flex flex-column gap-2">
                                            @csrf
                                            <input type="email" name="email" class="form-control form-control-sm iec-input" placeholder="Email baru Admin" required>
                                            <button type="submit" class="btn btn-sm btn-iec-outline">Kirim Verifikasi</button>
                                        </form>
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

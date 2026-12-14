@extends('layouts.dashboard')

@section('title', 'Pengaturan Akun, Email & WhatsApp — International English Course')
@section('role_label', $roleLabel)

@section('sidebar')
    @if($roleLabel === 'Owner')
        @include('partials.sidebar-owner')
    @elseif($roleLabel === 'Admin')
        @include('partials.sidebar-admin')
    @else
        @include('partials.sidebar-siswa')
    @endif
@endsection

@section('content')
    <div class="iec-banner mb-4">
        <h1>Pengaturan Akun, Email &amp; WhatsApp</h1>
        <p>Kelola nomor WhatsApp aktif serta verifikasi alamat email resmi akun Anda untuk notifikasi dan pemulihan akun.</p>
    </div>

    @include('partials.flash-alerts')

    @if(empty($user->email))
        <div class="alert alert-warning border-warning mb-4" style="border-radius: 12px;">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Email Akun Belum Dilengkapi</div>
            <div style="font-size: 0.86rem;">
                Akun lama Anda belum memiliki alamat email terdaftar. Lengkapi dan verifikasi email Anda di bawah ini agar fitur <strong>Lupa Username</strong> dan <strong>Lupa Password</strong> dapat digunakan. Data lama, username, dan hak akses Anda tetap utuh.
            </div>
        </div>
    @elseif(!$user->hasVerifiedRecoveryEmail())
        <div class="alert alert-warning border-warning mb-4" style="border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold mb-1"><i class="bi bi-envelope-exclamation-fill me-1" aria-hidden="true"></i>Email Belum Diverifikasi</div>
                    <div style="font-size: 0.86rem;">
                        Email <strong>{{ $user->email }}</strong> belum diverifikasi dan belum dapat digunakan untuk pemulihan akun. Periksa kotak masuk email Anda atau kirim ulang tautan verifikasi.
                    </div>
                </div>
                <form action="{{ route('account.settings.email.resend') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-iec">Kirim Ulang Verifikasi</button>
                </form>
            </div>
        </div>
    @elseif(!empty($user->pending_email))
        <div class="alert alert-info mb-4" style="border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="fw-bold mb-1"><i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>Perubahan Email Menunggu Verifikasi</div>
                    <div style="font-size: 0.86rem;">
                        Email baru <strong>{{ $user->pending_email }}</strong> sedang menunggu verifikasi. Selama belum diverifikasi, email aktif Anda tetap <strong>{{ $user->email }}</strong> sehingga akses akun tidak terganggu.
                    </div>
                </div>
                <form action="{{ route('account.settings.email.resend') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-iec-outline">Kirim Ulang ke {{ $user->pending_email }}</button>
                </form>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="iec-card h-100">
                <div class="iec-card-title mb-3">Informasi Akun</div>
                <div class="d-flex flex-column gap-3" style="font-size: 0.9rem;">
                    <div>
                        <div class="text-iec-muted" style="font-size: 0.78rem;">Nama Lengkap</div>
                        <div class="fw-semibold">{{ $user->name }}</div>
                    </div>
                    <div>
                        <div class="text-iec-muted" style="font-size: 0.78rem;">Username</div>
                        <div class="fw-semibold">{{ $user->username }}</div>
                    </div>
                    <div>
                        <div class="text-iec-muted" style="font-size: 0.78rem;">Peran Akun</div>
                        <div>@include('partials.status-badge', ['status' => $roleLabel, 'tone' => 'green', 'size' => 'sm'])</div>
                    </div>
                    <div>
                        <div class="text-iec-muted" style="font-size: 0.78rem;">Nomor WhatsApp Aktif</div>
                        <div class="fw-semibold">{{ $currentWhatsapp ?: 'Belum dilengkapi' }}</div>
                    </div>
                    <div>
                        <div class="text-iec-muted" style="font-size: 0.78rem;">Email Aktif</div>
                        <div class="fw-semibold">{{ $user->email ?: 'Belum dilengkapi' }}</div>
                        <div class="mt-1">
                            @if($user->hasVerifiedRecoveryEmail())
                                @include('partials.status-badge', ['status' => 'Terverifikasi', 'tone' => 'green', 'size' => 'sm'])
                            @elseif(!empty($user->email))
                                @include('partials.status-badge', ['status' => 'Belum Terverifikasi', 'tone' => 'yellow', 'size' => 'sm'])
                            @else
                                @include('partials.status-badge', ['status' => 'Belum Tersedia', 'tone' => 'red', 'size' => 'sm'])
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7 d-flex flex-column gap-4">
            <div class="iec-card">
                <div class="iec-card-title mb-2">Perbarui Nomor WhatsApp</div>
                <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
                    Apabila nomor WhatsApp salah ketik atau berganti, Anda dapat memperbaruinya langsung di sini tanpa perlu membuat akun baru.
                </p>

                <form action="{{ route('account.settings.whatsapp.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="no_whatsapp" class="form-label iec-label">Nomor WhatsApp Aktif <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="no_whatsapp"
                            name="no_whatsapp"
                            value="{{ old('no_whatsapp', $currentWhatsapp) }}"
                            class="form-control iec-input @error('no_whatsapp') is-invalid @enderror"
                            placeholder="Contoh: 081234567890"
                            inputmode="tel"
                            required
                        >
                        <div class="text-iec-muted mt-1" style="font-size: 0.78rem;">
                            Gunakan nomor Indonesia aktif (diawali 08 atau 628). Notifikasi berikutnya otomatis menggunakan nomor terbaru ini.
                        </div>
                        @error('no_whatsapp')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-iec px-4">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>Simpan Nomor WhatsApp
                    </button>
                </form>
            </div>

            <div class="iec-card">
                <div class="iec-card-title mb-2">
                    {{ empty($user->email) ? 'Lengkapi Alamat Email' : 'Perbarui Alamat Email' }}
                </div>
                <p class="text-iec-muted mb-3" style="font-size: 0.84rem;">
                    Setiap akun wajib menggunakan email aktif yang unik. Perubahan email baru akan aktif setelah Anda mengklik tautan verifikasi yang dikirim ke email baru tersebut.
                </p>

                <form action="{{ route('account.settings.email.update') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label iec-label">Alamat Email {{ empty($user->email) ? '' : 'Baru' }} <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->pending_email ?: $user->email) }}" class="form-control iec-input @error('email') is-invalid @enderror" placeholder="contoh@email.com" required>
                        @error('email')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-iec px-4">
                        <i class="bi bi-envelope-check me-1" aria-hidden="true"></i>
                        {{ empty($user->email) ? 'Simpan & Kirim Verifikasi' : 'Kirim Verifikasi Email Baru' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

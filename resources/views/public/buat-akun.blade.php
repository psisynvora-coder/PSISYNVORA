@extends('layouts.public')

@section('title', 'Buat Akun Siswa — International English Course')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="iec-card p-4 p-lg-5">
                <div class="text-center mb-4">
                    <img src="{{ asset('images/logo-iec.png') }}" alt="Logo IEC" class="iec-logo-img mb-2" style="width: 68px; height: 68px;">
                    <div class="text-iec fw-bold" style="font-size: 0.9rem;">International English Course</div>
                    <h2 class="fw-bold mt-2 mb-1" style="font-size: 1.4rem;">Buat Akun Siswa</h2>
                    <p class="text-iec-muted mb-0" style="font-size: 0.84rem;">
                        Buat akun untuk memantau status waiting list dan posisi antrean Anda.
                    </p>
                </div>

                @if(session('success'))
                    <div class="alert alert-success border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger border-0 mb-3" style="border-radius: 10px; font-size: 0.86rem;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('buat-akun.submit') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="username" class="form-label iec-label">Username <span class="text-danger">*</span></label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" class="form-control iec-input" placeholder="Masukkan username" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label iec-label">Password <span class="text-danger">*</span></label>
                        <input type="password" id="password" name="password" class="form-control iec-input" placeholder="Masukkan password" required>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label iec-label">Konfirmasi Password <span class="text-danger">*</span></label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control iec-input" placeholder="Ulangi password" required>
                    </div>

                    <button type="submit" class="btn btn-iec w-100 py-2 mb-3">Buat Akun</button>

                    <div class="text-center" style="font-size: 0.85rem;">
                        <span class="text-iec-muted">Sudah punya akun?</span>
                        <a href="{{ route('iec.login') }}" class="text-iec fw-bold text-decoration-none ms-1">Login di sini</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

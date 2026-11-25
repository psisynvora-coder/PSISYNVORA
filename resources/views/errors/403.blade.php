@extends('layouts.public')

@section('title', 'Akses Ditolak — International English Course')

@section('content')
<div class="container">
    <div class="row justify-content-center py-5">
        <div class="col-md-6 text-center">
            <div class="iec-card p-5">
                <div class="text-iec-danger fw-bold mb-2" style="font-size: 3rem;">403</div>
                <h2 class="fw-bold mb-2" style="font-size: 1.4rem;">Anda tidak memiliki hak akses</h2>
                <p class="text-iec-muted mb-4" style="font-size: 0.92rem;">
                    Halaman atau fitur ini dibatasi berdasarkan peran pengguna (RBAC). Silakan kembali ke dashboard sesuai peran Anda.
                </p>
                <a href="{{ route('iec.login') }}" class="btn btn-iec px-4">Kembali ke Dashboard</a>
            </div>
        </div>
    </div>
</div>
@endsection

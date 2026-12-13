@extends('layouts.dashboard')

@section('title', 'Chat Owner IEC — International English Course')
@section('role_label', 'Siswa')

@section('sidebar')
    @include('partials.sidebar-siswa')
@endsection

@section('content')
    <div class="iec-card p-4" style="width: 100%; max-width: 100%;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h1 class="h5 fw-bold text-iec mb-1">
                    <i class="bi bi-chat-dots me-2" aria-hidden="true"></i>Chat dengan Owner IEC
                </h1>
                <p class="text-iec-muted mb-0" style="font-size: 0.85rem;">
                    Gunakan percakapan ini untuk membahas pendaftaran, ketersediaan jadwal, jadwal alternatif, dan konfirmasi keikutsertaan.
                </p>
            </div>
            <a href="{{ route('siswa.dashboard') }}" class="btn btn-sm btn-iec-outline rounded-pill px-3">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard
            </a>
        </div>

        @include('partials.flash-alerts')

        <div class="p-3 mb-3 rounded-3" style="background: #F4F9F6; border: 1px solid #DFECE4; max-height: 420px; overflow-y: auto;">
            @forelse($messages as $m)
                @php
                    $isSiswaMsg = $m->pengirim_role === \App\Models\ChatPesan::ROLE_SISWA;
                @endphp
                <div class="d-flex flex-column {{ $isSiswaMsg ? 'align-items-end' : 'align-items-start' }} mb-3">
                    <div class="p-3 rounded-3 shadow-sm" style="max-width: 82%; background: {{ $isSiswaMsg ? '#097A4A' : '#FFFFFF' }}; color: {{ $isSiswaMsg ? '#FFFFFF' : '#132A3A' }}; border: 1px solid {{ $isSiswaMsg ? '#097A4A' : '#DCEBE2' }};">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1" style="font-size: 0.74rem; opacity: 0.88;">
                            <strong>{{ $isSiswaMsg ? 'Anda' : 'Owner IEC' }}</strong>
                            <span class="badge {{ $isSiswaMsg ? 'bg-light text-dark' : 'bg-success-subtle text-success' }}">{{ $m->topik }}</span>
                        </div>
                        <div style="white-space: pre-line; font-size: 0.87rem;">{{ $m->pesan }}</div>
                        <div class="mt-2" style="font-size: 0.71rem; opacity: 0.8;">
                            {{ $m->created_at ? $m->created_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA' : '-' }}
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-4 text-iec-muted" style="font-size: 0.86rem;">
                    <i class="bi bi-chat-square-text d-block mb-2" style="font-size: 1.6rem; color: #9BB8A8;"></i>
                    Belum ada percakapan dengan Owner IEC. Kirim pesan di bawah ini jika ada pertanyaan terkait jadwal atau pendaftaran.
                </div>
            @endforelse
        </div>

        <form action="{{ route('siswa.chat.send') }}" method="POST">
            @csrf
            <div class="row g-2 mb-2">
                <div class="col-md-4">
                    <label for="siswaChatTopik" class="form-label iec-label mb-1" style="font-size: 0.8rem;">Topik Pesan</label>
                    <select id="siswaChatTopik" name="topik" class="form-select form-select-sm">
                        @foreach(\App\Models\ChatPesan::TOPIK_OPTIONS as $topikOpt)
                            <option value="{{ $topikOpt }}" {{ old('topik') === $topikOpt ? 'selected' : '' }}>{{ $topikOpt }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <label for="siswaChatPesan" class="form-label iec-label mb-1" style="font-size: 0.8rem;">Pesan untuk Owner IEC</label>
                <textarea id="siswaChatPesan" name="pesan" rows="3" class="form-control" placeholder="Tulis pertanyaan atau konfirmasi Anda..." required>{{ old('pesan') }}</textarea>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-iec rounded-pill px-4">
                    <i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Pesan
                </button>
            </div>
        </form>
    </div>
@endsection

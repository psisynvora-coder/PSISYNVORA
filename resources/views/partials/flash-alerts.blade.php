@php
    $sanitizeError = static function (string $msg): string {
        $lower = mb_strtolower($msg);
        $technicalPatterns = [
            'sqlstate',
            'pdoexception',
            'queryexception',
            'stack trace',
            'undefined variable',
            'undefined array key',
            'call to a member function',
            'syntax error',
            'integrity constraint violation',
            'base table or view not found',
        ];
        foreach ($technicalPatterns as $pattern) {
            if (str_contains($lower, $pattern)) {
                return 'Terjadi gangguan teknis sementara. Silakan coba lagi atau hubungi Admin IEC.';
            }
        }
        return $msg;
    };
@endphp

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 mb-3 d-flex align-items-start gap-2 shadow-sm" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-check-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-grow-1">{{ session('success') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if(session('status'))
    <div class="alert alert-success alert-dismissible fade show border-0 mb-3 d-flex align-items-start gap-2 shadow-sm" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-check-circle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-grow-1">{{ session('status') }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 mb-3 d-flex align-items-start gap-2 shadow-sm" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-grow-1">{{ $sanitizeError((string) session('error')) }}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 mb-3 d-flex align-items-start gap-2 shadow-sm" role="alert" style="border-radius: 12px; font-size: 14px;">
        <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0" aria-hidden="true"></i>
        <div class="flex-grow-1">
            @if($errors->count() === 1)
                <div>{{ $sanitizeError((string) $errors->first()) }}</div>
            @else
                <div class="fw-bold mb-1">Mohon periksa kembali isian berikut:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $sanitizeError((string) $error) }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

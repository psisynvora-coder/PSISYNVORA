@php
    $rawWa = preg_replace('/[^0-9]/', '', (string) config('iec_payment.office.whatsapp', '6282293259049'));
    if (str_starts_with($rawWa, '0')) {
        $rawWa = '62' . substr($rawWa, 1);
    }
    $waMessage = $message ?? 'Halo Admin IEC, saya ingin bertanya mengenai informasi kursus bahasa Inggris.';
    $waHref = 'https://wa.me/' . $rawWa . '?text=' . rawurlencode($waMessage);
    $mode = $mode ?? 'card';
    $title = $title ?? 'Butuh Bantuan Admin IEC?';
    $description = $description ?? 'Hubungi Admin IEC melalui WhatsApp jika Anda memiliki pertanyaan atau kendala.';
    $buttonLabel = $buttonLabel ?? 'Chat Bantuan via WhatsApp';
@endphp

@if($mode === 'floating')
    <a
        href="{{ $waHref }}"
        target="_blank"
        rel="noopener noreferrer"
        class="iec-wa-help-float"
        aria-label="Chat WhatsApp bantuan IEC"
        title="Chat Bantuan IEC via WhatsApp"
    >
        <i class="bi bi-whatsapp" aria-hidden="true"></i>
        <span class="d-none d-sm-inline">Bantuan WA</span>
    </a>
@else
    <div class="iec-wa-help-card">
        <div class="d-flex align-items-start gap-3">
            <span class="iec-wa-help-icon" aria-hidden="true">
                <i class="bi bi-whatsapp"></i>
            </span>
            <div>
                <div class="fw-bold" style="font-size: 15px; color: #162E24;">{{ $title }}</div>
                <p class="text-iec-muted mb-0" style="font-size: 14px; line-height: 1.5;">{{ $description }}</p>
            </div>
        </div>
        <a
            href="{{ $waHref }}"
            target="_blank"
            rel="noopener noreferrer"
            class="btn iec-btn-wa flex-shrink-0"
        >
            <i class="bi bi-whatsapp me-2" aria-hidden="true"></i>
            <span>{{ $buttonLabel }}</span>
        </a>
    </div>
@endif

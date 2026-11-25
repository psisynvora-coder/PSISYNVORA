@extends('layouts.app')

@section('title', 'Pendaftaran Calon Siswa - International English Course (IEC)')

@section('content')
<div class="container py-5">
    <div class="row g-4 align-items-start">
        <!-- Left Side: Information -->
        <div class="col-lg-5">
            <h1 class="display-6 fw-extrabold text-dark mb-3" style="font-weight: 800;">
                Pendaftaran<br><span style="color: var(--iec-green);">Calon Siswa Baru</span>
            </h1>
            <p class="text-secondary mb-4" style="font-size: 1.05rem;">
                Lengkapi data diri pendaftaran Anda. Penentuan kelompok kelas akan diproses sesuai alur resmi penempatan IEC.
            </p>

            <div class="p-4 rounded-4 mb-4" style="background-color: var(--iec-green-subtle); border: 1px solid #ccebdc;">
                <h6 class="fw-bold mb-3" style="color: var(--iec-green);">
                    <i class="bi bi-shield-check me-1"></i> Informasi Jalur Penempatan
                </h6>
                <ul class="list-unstyled mb-0 d-flex flex-column gap-2 text-secondary small">
                    <li class="d-flex align-items-start">
                        <i class="bi bi-dot fs-4 text-success lh-1 me-1"></i>
                        <span><strong>Belum pernah kursus:</strong> ditentukan otomatis ke Children Level 1 (SD) atau Elementary Level 1 (SMP/SMA/Umum), lalu diproses prioritasnya melalui metode SAW.</span>
                    </li>
                    <li class="d-flex align-items-start">
                        <i class="bi bi-dot fs-4 text-success lh-1 me-1"></i>
                        <span><strong>Pernah kursus:</strong> wajib mengikuti tes penempatan terlebih dahulu. Jenis kelas, level, dan jadwal akan ditentukan oleh Owner berdasarkan hasil tes.</span>
                    </li>
                    <li class="d-flex align-items-start">
                        <i class="bi bi-dot fs-4 text-success lh-1 me-1"></i>
                        <span>Kapasitas maksimal kelompok belajar adalah 13 siswa.</span>
                    </li>
                </ul>
            </div>

            <div class="p-3 bg-white border rounded-3 d-flex align-items-center gap-3">
                <i class="bi bi-info-circle fs-3 text-secondary"></i>
                <div class="small text-muted">
                    Sudah pernah mendaftar sebelumnya? <a href="{{ route('login') }}" class="text-success fw-bold text-decoration-none">Masuk ke Akun Anda</a>
                </div>
            </div>
        </div>

        <!-- Right Side: Form Card -->
        <div class="col-lg-7">
            <div class="iec-card p-4 p-md-5">
                <div class="mb-4">
                    <h3 class="fw-bold text-dark mb-1">Form Pendaftaran Waiting List</h3>
                    <p class="text-muted small mb-0">Isi semua data yang diperlukan untuk masuk ke antrean pendaftaran.</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 px-3 mb-4 rounded-3 small">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon periksa kembali formulir yang Anda isi:
                        <ul class="mb-0 mt-1 ps-3">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('register.store') }}" method="POST" id="registrationForm">
                    @csrf

                    <!-- Nama Lengkap -->
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold small text-dark">Nama lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control py-2 @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required>
                        @error('name')
                            <div class="invalid-feedback small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Nomor WhatsApp -->
                    <div class="mb-3">
                        <label for="whatsapp" class="form-label fw-semibold small text-dark">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control py-2 @error('whatsapp') is-invalid @enderror" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" placeholder="08xxxxxxxxxx" required>
                        <div class="form-text text-muted" style="font-size: 0.78rem;">Pastikan nomor yang diisi masih aktif untuk konfirmasi penempatan kelas.</div>
                        @error('whatsapp')
                            <div class="invalid-feedback small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Jenjang Pendidikan -->
                    <div class="mb-3">
                        <label for="education_level" class="form-label fw-semibold small text-dark">Jenjang pendidikan <span class="text-danger">*</span></label>
                        <select class="form-select py-2 @error('education_level') is-invalid @enderror" id="education_level" name="education_level" required onchange="togglePathSections()">
                            <option value="" disabled {{ old('education_level') ? '' : 'selected' }}>Pilih jenjang pendidikan</option>
                            <option value="SD" {{ old('education_level') == 'SD' ? 'selected' : '' }}>SD (Sekolah Dasar)</option>
                            <option value="SMP" {{ old('education_level') == 'SMP' ? 'selected' : '' }}>SMP (Sekolah Menengah Pertama)</option>
                            <option value="SMA" {{ old('education_level') == 'SMA' ? 'selected' : '' }}>SMA / SMK / Sederajat</option>
                            <option value="Mahasiswa/Umum" {{ old('education_level') == 'Mahasiswa/Umum' ? 'selected' : '' }}>Mahasiswa / Umum</option>
                        </select>
                        @error('education_level')
                            <div class="invalid-feedback small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Pernah mengikuti kursus? -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark d-block">Pernah mengikuti kursus bahasa Inggris? <span class="text-danger">*</span></label>
                        <div class="d-flex gap-4 mt-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_course_experience" id="exp_no" value="0" {{ old('has_course_experience', '0') == '0' ? 'checked' : '' }} required onchange="togglePathSections()">
                                <label class="form-check-label small" for="exp_no">
                                    Belum pernah
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_course_experience" id="exp_yes" value="1" {{ old('has_course_experience') == '1' ? 'checked' : '' }} onchange="togglePathSections()">
                                <label class="form-check-label small" for="exp_yes">
                                    Pernah
                                </label>
                            </div>
                        </div>
                        @error('has_course_experience')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- JALUR B: SISWA PERNAH KURSUS (Informasi Wajib Tes Penempatan) -->
                    <div id="section_experienced" class="mb-4 p-3 rounded-3" style="background-color: #f0fdf4; border: 1px solid #86efac; display: none;">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 38px; height: 38px; background-color: #0d6e43;">
                                <i class="bi bi-info-circle-fill fs-5"></i>
                            </div>
                            <div>
                                <div class="fw-bold mb-1" style="color: #0d6e43; font-size: 0.95rem;">Informasi Tes Penempatan</div>
                                <p class="mb-0 text-secondary" style="font-size: 0.88rem; line-height: 1.5;">
                                    Anda wajib mengikuti tes penempatan terlebih dahulu. Jenis kelas, level, dan jadwal akan ditentukan oleh Owner berdasarkan hasil tes.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- JALUR A: SISWA BELUM PERNAH KURSUS -->
                    <div id="section_unexperienced">
                        <!-- Kelompok Pembelajaran (Ditentukan Otomatis) -->
                        <div class="mb-3 p-3 rounded-3" style="background-color: #f0fdf4; border: 1px solid #86efac;">
                            <label class="form-label fw-semibold small mb-1 d-flex align-items-center gap-1" style="color: #0d6e43;">
                                <i class="bi bi-diagram-3-fill"></i> Kelompok Pembelajaran (Ditentukan Otomatis)
                            </label>
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="fw-bold mb-0" id="auto_group_title" style="color: #0d6e43;">Elementary Level 1</h6>
                                    <div class="text-muted small" id="auto_group_desc" style="font-size: 0.78rem;">
                                        Diarahkan otomatis untuk siswa baru (SMP / SMA / Mahasiswa / Umum).
                                    </div>
                                </div>
                                <span class="badge bg-white border px-2 py-1 small" id="auto_group_badge" style="color: #0d6e43; border-color: #86efac !important;">Level 1</span>
                            </div>
                        </div>

                        <!-- Pilihan Jadwal (Hanya untuk Belum Pernah Kursus) -->
                        <div class="mb-4" id="schedule_field_container">
                            <label for="preferred_schedule_id" class="form-label fw-semibold small text-dark">Pilihan jadwal (pilih satu) <span class="text-danger">*</span></label>
                            <select class="form-select py-2 @error('preferred_schedule_id') is-invalid @enderror" id="preferred_schedule_id" name="preferred_schedule_id" required>
                                <option value="" disabled {{ old('preferred_schedule_id') ? '' : 'selected' }}>Pilih jadwal pembelajaran</option>
                                @foreach($scheduleSlots as $slot)
                                    <option value="{{ $slot->id }}" {{ old('preferred_schedule_id') == $slot->id ? 'selected' : '' }}>
                                        {{ $slot->label }} ({{ $slot->days }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted" style="font-size: 0.78rem;">
                                Pilihan jadwal: Senin/Rabu/Jumat atau Selasa/Kamis/Sabtu, pukul 15.00–16.30, 16.30–18.00, atau 19.00–20.30.
                            </div>
                            @error('preferred_schedule_id')
                                <div class="invalid-feedback small">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Elemen DOM Tersembunyi (Menjaga Kompatibilitas Pengujian & Validasi Kesesuaian Jenjang) -->
                    <div id="hidden_level_wrapper" style="display: none;">
                        <select id="target_level_id" name="target_level_id">
                            <option value="">Pilih Program / Jenis Kelas</option>
                            <optgroup label="Children (Khusus Siswa SD)">
                                <option value="1" {{ old('target_level_id') == '1' ? 'selected' : '' }}>Children Level 1 (SD - Pemula)</option>
                                <option value="2" {{ old('target_level_id') == '2' ? 'selected' : '' }}>Children Level 2 (SD - Lanjutan)</option>
                            </optgroup>
                            <optgroup label="Elementary (Siswa SMP, SMA, &amp; Pemula)">
                                <option value="3" {{ old('target_level_id') == '3' ? 'selected' : '' }}>Elementary Level 1 (SMP/SMA/Umum - Pemula)</option>
                                <option value="4" {{ old('target_level_id') == '4' ? 'selected' : '' }}>Elementary Level 2 (SMP/SMA/Umum - Lanjutan)</option>
                            </optgroup>
                            <optgroup label="Intermediate (Siswa SMA, Mahasiswa, &amp; Umum)">
                                <option value="5" {{ old('target_level_id') == '5' ? 'selected' : '' }}>Intermediate Level 1 (SMA/Mhs/Umum - Menengah)</option>
                                <option value="6" {{ old('target_level_id') == '6' ? 'selected' : '' }}>Intermediate Level 2 (SMA/Mhs/Umum - Lanjutan)</option>
                            </optgroup>
                            <optgroup label="Conversation (Mahasiswa, Karyawan, &amp; Umum)">
                                <option value="7" {{ old('target_level_id') == '7' ? 'selected' : '' }}>Conversation Level 1 (Mhs/Karyawan/Umum - Percakapan Aktif)</option>
                                <option value="8" {{ old('target_level_id') == '8' ? 'selected' : '' }}>Conversation Level 2 (Mhs/Karyawan/Umum - Lanjutan)</option>
                            </optgroup>
                        </select>
                        <div id="class_validation_feedback"></div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="btn_submit_registration" class="btn btn-iec-primary w-100 py-2 fs-6">
                        <i class="bi bi-send-check me-1"></i> Daftar Antrean
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function togglePathSections() {
        const expYes = document.getElementById('exp_yes');
        const eduSelect = document.getElementById('education_level');
        const targetSelect = document.getElementById('target_level_id');
        const scheduleSelect = document.getElementById('preferred_schedule_id');
        const sectionUnexp = document.getElementById('section_unexperienced');
        const sectionExp = document.getElementById('section_experienced');
        const autoGroupTitle = document.getElementById('auto_group_title');
        const autoGroupDesc = document.getElementById('auto_group_desc');
        const submitBtn = document.getElementById('btn_submit_registration');

        const isExperienced = expYes && expYes.checked;
        const edu = eduSelect ? eduSelect.value : '';

        if (isExperienced) {
            // JALUR B: SISWA PERNAH KURSUS
            // 1. Hilangkan pilihan jenis kelas, level, dan jadwal dari formulir
            if (sectionUnexp) sectionUnexp.style.display = 'none';
            if (sectionExp) sectionExp.style.display = 'block';

            // 2. Nonaktifkan input jadwal agar tidak dikirim & tidak required
            if (scheduleSelect) {
                scheduleSelect.disabled = true;
                scheduleSelect.required = false;
                scheduleSelect.value = '';
            }

            // 3. Kosongkan target level agar tidak ditentukan sendiri
            if (targetSelect) {
                targetSelect.disabled = true;
                targetSelect.value = '';
            }
        } else {
            // JALUR A: SISWA BELUM PERNAH KURSUS
            // 1. Tampilkan bagian kelas otomatis & pilihan jadwal
            if (sectionUnexp) sectionUnexp.style.display = 'block';
            if (sectionExp) sectionExp.style.display = 'none';

            // 2. Aktifkan input jadwal (wajib diisi)
            if (scheduleSelect) {
                scheduleSelect.disabled = false;
                scheduleSelect.required = true;
            }

            // 3. Tentukan kelompok secara otomatis berdasarkan jenjang pendidikan:
            // SD -> Children Level 1 (ID 1)
            // SMP, SMA, dan Umum -> Elementary Level 1 (ID 3)
            if (targetSelect) {
                targetSelect.disabled = false;
                if (edu === 'SD') {
                    targetSelect.value = '1';
                    if (autoGroupTitle) autoGroupTitle.textContent = 'Children Level 1';
                    if (autoGroupDesc) autoGroupDesc.textContent = 'Diarahkan otomatis untuk siswa jenjang SD.';
                } else {
                    targetSelect.value = '3';
                    if (autoGroupTitle) autoGroupTitle.textContent = 'Elementary Level 1';
                    if (autoGroupDesc) autoGroupDesc.textContent = 'Diarahkan otomatis untuk siswa baru (' + (edu ? edu : 'SMP / SMA / Mahasiswa / Umum') + ').';
                }
            }
        }

        if (submitBtn) submitBtn.disabled = false;
        runValidation();
    }

    function runValidation() {
        const eduSelect = document.getElementById('education_level');
        const targetSelect = document.getElementById('target_level_id');
        const expRadios = document.getElementsByName('has_course_experience');
        const submitBtn = document.getElementById('btn_submit_registration');
        const feedbackBox = document.getElementById('class_validation_feedback');

        if (!eduSelect || !targetSelect || !feedbackBox) return;

        const edu = eduSelect.value;
        const targetId = parseInt(targetSelect.value);
        let hasExp = false;
        for (const r of expRadios) {
            if (r.checked && r.value === '1') {
                hasExp = true;
                break;
            }
        }

        if (submitBtn) submitBtn.disabled = false;

        if (!targetId || isNaN(targetId)) {
            feedbackBox.innerHTML = '';
            return;
        }

        let courseName = '';
        let isLevel2 = false;
        if (targetId === 1 || targetId === 2) {
            courseName = 'Children';
            isLevel2 = (targetId === 2);
        } else if (targetId === 3 || targetId === 4) {
            courseName = 'Elementary';
            isLevel2 = (targetId === 4);
        } else if (targetId === 5 || targetId === 6) {
            courseName = 'Intermediate';
            isLevel2 = (targetId === 6);
        } else if (targetId === 7 || targetId === 8) {
            courseName = 'Conversation';
            isLevel2 = (targetId === 8);
        }

        let errorMsg = null;
        let appropriateGroupName = (edu === 'SD') ? 'Children Level 1' : 'Elementary Level 1';

        if (!hasExp) {
            if (edu === 'SD') {
                if (courseName !== 'Children') {
                    errorMsg = `Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SD, sedangkan kelas ${courseName} diperuntukkan bagi siswa SMP/SMA/Mahasiswa/Umum. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Children Level 1.`;
                } else if (isLevel2) {
                    errorMsg = `Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Children Level 1.`;
                }
            } else if (edu === 'SMP') {
                if (courseName === 'Children') {
                    errorMsg = `Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMP, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (isLevel2) {
                    errorMsg = `Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (courseName !== 'Elementary') {
                    errorMsg = `Pilihan kelas tidak sesuai. Kelas ${courseName} diperuntukkan bagi tingkat lanjutan. Untuk siswa jenjang SMP yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                }
            } else if (edu === 'SMA') {
                if (courseName === 'Children') {
                    errorMsg = `Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMA, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (isLevel2) {
                    errorMsg = `Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (courseName !== 'Elementary') {
                    errorMsg = `Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah SMA, namun untuk siswa yang belum pernah mengikuti kursus tidak dapat langsung masuk ke kelas ${courseName}. Kelompok yang sesuai adalah Elementary Level 1.`;
                }
            } else if (edu === 'Mahasiswa/Umum') {
                if (courseName === 'Children') {
                    errorMsg = `Pilihan kelas tidak sesuai. Jenjang pendidikan yang kamu masukkan adalah Mahasiswa/Umum, sedangkan kelas Children diperuntukkan bagi siswa SD. Untuk siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (isLevel2) {
                    errorMsg = `Pilihan kelas tidak sesuai. Level 2 merupakan kelas lanjutan yang mensyaratkan kelulusan ujian. Untuk siswa baru yang belum pernah kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                } else if (courseName !== 'Elementary') {
                    errorMsg = `Pilihan kelas tidak sesuai. Kelas ${courseName} mensyaratkan pengalaman kursus sebelumnya dan evaluasi tes penempatan Owner. Untuk calon siswa yang belum pernah mengikuti kursus, kelompok yang sesuai adalah Elementary Level 1.`;
                }
            }
        }

        if (errorMsg) {
            if (submitBtn) submitBtn.disabled = true;
            feedbackBox.innerHTML = `
                <div class="alert alert-danger d-flex flex-column gap-2 p-3 rounded-3 mb-0" style="border-left: 4px solid #dc3545; background-color: #fff5f5;">
                    <div class="d-flex align-items-start gap-2">
                        <i class="bi bi-x-circle-fill text-danger fs-5 lh-1 mt-0.5"></i>
                        <div class="small text-danger fw-medium">
                            ${errorMsg}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top border-danger-subtle mt-1">
                        <button type="button" class="btn btn-sm btn-success px-3 py-1 fw-semibold shadow-xs" onclick="autoSelectAppropriateGroup()">
                            <i class="bi bi-check-circle me-1"></i> Pilih Kelompok yang Sesuai (${appropriateGroupName})
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1" onclick="resetClassSelection()">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Kembali ke Formulir
                        </button>
                    </div>
                </div>
            `;
        } else {
            feedbackBox.innerHTML = '';
        }
    }

    function autoSelectAppropriateGroup() {
        const eduSelect = document.getElementById('education_level');
        const targetSelect = document.getElementById('target_level_id');
        if (!eduSelect || !targetSelect) return;

        const edu = eduSelect.value;
        if (edu === 'SD') {
            targetSelect.value = '1';
        } else {
            targetSelect.value = '3';
        }
        togglePathSections();
    }

    function resetClassSelection() {
        const targetSelect = document.getElementById('target_level_id');
        if (targetSelect) {
            targetSelect.value = '';
        }
        togglePathSections();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const eduSelect = document.getElementById('education_level');
        const targetSelect = document.getElementById('target_level_id');
        const expRadios = document.getElementsByName('has_course_experience');

        if (eduSelect) {
            eduSelect.addEventListener('change', togglePathSections);
        }

        if (targetSelect) {
            targetSelect.addEventListener('change', runValidation);
        }

        expRadios.forEach(function(r) {
            r.addEventListener('change', togglePathSections);
        });

        togglePathSections();
    });
</script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Pendaftaran Kursus — KursusKu')

@section('content')
<div class="form-page-section py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">

                <div class="text-center mb-4">
                    <span class="hero-tag d-inline-block mb-2">Formulir Pendaftaran</span>
                    <h1 class="h2 fw-bold text-dark">Pendaftaran Kursus</h1>
                    <p class="text-muted">Pilih program kursus yang tersedia dan lengkapi data diri Anda untuk mendaftar secara langsung.</p>
                </div>

                @if (session('registration_success'))
                    @php $reg = session('registration_success'); @endphp
                    <div class="alert alert-success shadow-sm mb-4" role="alert">
                        <div class="fw-bold mb-1">Pendaftaran Berhasil Disimpan!</div>
                        <p class="mb-1 small">
                            Terima kasih, <strong>{{ $reg['participant_name'] }}</strong>. Pendaftaran Anda pada kursus
                            <strong>{{ $reg['course_name'] }} ({{ $reg['course_code'] }})</strong> telah tercatat dengan status
                            <span class="badge bg-success-subtle text-success border border-success-subtle text-capitalize">{{ $reg['status'] }}</span>.
                        </p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger shadow-sm mb-4" role="alert">
                        <div class="fw-bold mb-1">Periksa kembali isian formulir:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-container-card">
                    <form id="public-registration-form" action="{{ route('pendaftaran.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        {{-- Select Pilih Kursus --}}
                        <div class="mb-3">
                            <label for="course_id" class="form-label">Pilih Kursus <span class="text-danger">*</span></label>
                            <select class="form-select @error('course_id') is-invalid @enderror"
                                    id="course_id"
                                    name="course_id"
                                    required>
                                <option value="">-- Pilih Kursus Tersedia --</option>
                                @foreach ($courses as $c)
                                    <option value="{{ $c->id }}" @selected(old('course_id') == $c->id)>
                                        {{ $c->name }} ({{ $c->code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('course_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Area Informasi Availability --}}
                        <div class="mb-3">
                            <label class="form-label text-muted small">Status Ketersediaan Kuota</label>
                            <div id="course-availability" class="alert alert-secondary mb-0" role="status" aria-live="polite">
                                Pilih kursus untuk melihat kuota dan status ketersediaan.
                            </div>
                        </div>

                        {{-- Input Nama --}}
                        <div class="mb-3">
                            <label for="name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="Masukkan nama lengkap Anda"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Input Email --}}
                        <div class="mb-3">
                            <label for="email" class="form-label">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="nama@email.com"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Input No. HP (Opsional) --}}
                        <div class="mb-3">
                            <label for="phone" class="form-label">Nomor Telepon / HP <span class="text-muted small fw-normal">(Opsional)</span></label>
                            <input type="text"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone') }}"
                                   placeholder="08xxxxxxxxxx">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Upload Foto Participant (Opsional) --}}
                        <div class="mb-3">
                            <label for="photo" class="form-label">Foto Peserta <span class="text-muted small fw-normal">(Opsional — JPG, JPEG, PNG, WEBP, maks. 2 MB)</span></label>
                            <input type="file"
                                   class="form-control @error('photo') is-invalid @enderror"
                                   id="photo"
                                   name="photo"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            @error('photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div id="photo-preview-wrapper" class="mt-2 d-none">
                                <img id="photo-preview-img" src="" alt="Preview foto peserta" class="rounded border" style="max-height: 120px; object-fit: cover;">
                            </div>
                        </div>

                        {{-- Tombol Daftar --}}
                        <div class="d-grid mt-4">
                            <button type="submit" id="submit-registration-btn" class="btn btn-true-pink py-2">
                                Daftar Kursus
                            </button>
                        </div>
                    </form>
                </div>

                <div class="text-center mt-4">
                    <a href="{{ route('home') }}" class="text-decoration-none text-muted small">
                        &larr; Kembali ke Beranda
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const photoInput = document.getElementById('photo');
    const previewWrapper = document.getElementById('photo-preview-wrapper');
    const previewImg = document.getElementById('photo-preview-img');
    const form = document.getElementById('public-registration-form');
    const submitBtn = document.getElementById('submit-registration-btn');

    if (photoInput && previewWrapper && previewImg) {
        photoInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (file && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewWrapper.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                previewImg.src = '';
                previewWrapper.classList.add('d-none');
            }
        });
    }

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses Pendaftaran...';
        });
    }
});
</script>
@endsection

@extends('layouts.admin')

@section('title', 'Tambah Anggota Baru')
@section('page_title', 'Tambah Anggota Baru')
@section('page_subtitle', 'Daftarkan mahasiswa sebagai anggota perpustakaan yang berhak meminjam buku')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.anggota.index') }}" class="text-decoration-none">Anggota</a></li>
  <li class="breadcrumb-item active" aria-current="page">Tambah</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm max-w-4xl">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Formulir Pendaftaran Anggota Mahasiswa</h2>
    </div>

    <div class="card-body">
      <form method="POST" action="{{ route('admin.anggota.store') }}" enctype="multipart/form-data">
        @csrf

        <div class="mb-4 pb-3 border-bottom">
          <label class="form-label fw-semibold d-block">Foto Profil (Opsional)</label>
          <div class="d-flex align-items-center gap-3">
            <div class="position-relative" style="width: 64px; height: 64px;">
              <img id="member-photo-preview" src="" alt="Pratinjau foto profil" class="rounded-circle border shadow-sm w-100 h-100 d-none" style="object-fit: cover;" onerror="this.classList.add('d-none'); document.getElementById('member-photo-placeholder').classList.remove('d-none');" />
              <div id="member-photo-placeholder" class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center w-100 h-100 shadow-sm fw-bold fs-4">
                <i class="bi bi-person"></i>
              </div>
            </div>

            <div class="flex-grow-1">
              <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                <label for="profile_photo" class="btn btn-sm btn-outline-primary mb-0">
                  <i class="bi bi-camera me-1"></i> Pilih Foto
                  <input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="d-none" />
                </label>
                <button type="button" id="member-cancel-photo" class="btn btn-sm btn-outline-secondary d-none">
                  Batalkan Pilihan
                </button>
              </div>
              <div class="form-text small text-secondary">
                Format JPG, PNG, atau WebP. Maksimal 2 MB. File perlu dipilih ulang jika validasi formulir gagal.
              </div>
              @error('profile_photo')
                <div class="text-danger small mt-1">{{ $message }}</div>
              @enderror
            </div>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Nama lengkap mahasiswa" required />
            @error('name')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="nama@kampus.ac.id" required />
            @error('email')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label for="student_number" class="form-label fw-semibold">NIM Mahasiswa <span class="text-danger">*</span></label>
            <input type="text" id="student_number" name="student_number" value="{{ old('student_number') }}" class="form-control @error('student_number') is-invalid @enderror" placeholder="Nomor Induk Mahasiswa" required />
            @error('student_number')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-4">
            <label for="study_program" class="form-label fw-semibold">Program Studi</label>
            <input type="text" id="study_program" name="study_program" value="{{ old('study_program') }}" class="form-control @error('study_program') is-invalid @enderror" placeholder="Contoh: Sistem Informasi" />
            @error('study_program')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-4">
            <label for="phone_number" class="form-label fw-semibold">Nomor Telepon</label>
            <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number') }}" class="form-control @error('phone_number') is-invalid @enderror" placeholder="Contoh: 08123456789" />
            @error('phone_number')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="mb-3">
          <label for="address" class="form-label fw-semibold">Alamat Lengkap</label>
          <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror" placeholder="Alamat domisili atau tempat tinggal...">{{ old('address') }}</textarea>
          @error('address')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="password" class="form-label fw-semibold">Kata Sandi Akun <span class="text-danger">*</span></label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required autocomplete="new-password" />
            @error('password')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="password_confirmation" class="form-label fw-semibold">Ulangi Kata Sandi <span class="text-danger">*</span></label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" required autocomplete="new-password" />
          </div>
        </div>

        <div class="form-check form-switch mb-4">
          <input type="hidden" name="is_active" value="0" />
          <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('_token') ? ((string) old('is_active') === '1' ? 'checked' : '') : 'checked' }} />
          <label class="form-check-label fw-semibold" for="is_active">Aktifkan akun anggota secara langsung</label>
          <div class="form-text small text-secondary">
            Akun yang aktif dapat langsung masuk dan meminjam buku di perpustakaan.
          </div>
          @error('is_active')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-person-check me-1"></i> Simpan Anggota
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function() {
    const fileInput = document.getElementById('profile_photo');
    const previewImg = document.getElementById('member-photo-preview');
    const placeholder = document.getElementById('member-photo-placeholder');
    const cancelBtn = document.getElementById('member-cancel-photo');
    let objectUrl = null;

    if (fileInput) {
      fileInput.addEventListener('change', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }

        const file = this.files && this.files[0];
        if (file) {
          objectUrl = URL.createObjectURL(file);
          if (previewImg) {
            previewImg.src = objectUrl;
            previewImg.classList.remove('d-none');
          }
          if (placeholder) {
            placeholder.classList.add('d-none');
          }
          if (cancelBtn) {
            cancelBtn.classList.remove('d-none');
          }
        }
      });
    }

    if (cancelBtn && fileInput) {
      cancelBtn.addEventListener('click', function() {
        fileInput.value = '';
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }
        if (previewImg) {
          previewImg.src = '';
          previewImg.classList.add('d-none');
        }
        if (placeholder) {
          placeholder.classList.remove('d-none');
        }
        cancelBtn.classList.add('d-none');
      });
    }
  })();
</script>
@endpush

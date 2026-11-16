@extends('layouts.admin')

@section('title', 'Tambah Admin Baru')
@section('page_title', 'Tambah Admin Baru')
@section('page_subtitle', 'Daftarkan administrator baru untuk mengelola sistem informasi perpustakaan')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.admins.index') }}" class="text-decoration-none">Data Admin</a></li>
  <li class="breadcrumb-item active" aria-current="page">Tambah Admin</li>
@endsection

@section('content')
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Formulir Tambah Administrator</h2>
        </div>

        <div class="card-body p-4">
          <form method="POST" action="{{ route('admin.admins.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="mb-4 pb-3 border-bottom">
              <label class="form-label fw-semibold d-block">Foto Profil (Opsional)</label>
              <div class="d-flex align-items-center gap-3">
                <div class="position-relative" style="width: 64px; height: 64px;">
                  <img id="admin-photo-preview" src="" alt="Pratinjau foto profil" class="rounded-circle border shadow-sm w-100 h-100 d-none" style="object-fit: cover;" onerror="this.classList.add('d-none'); document.getElementById('admin-photo-placeholder').classList.remove('d-none');" />
                  <div id="admin-photo-placeholder" class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center w-100 h-100 shadow-sm fw-bold fs-4">
                    <i class="bi bi-person"></i>
                  </div>
                </div>

                <div class="flex-grow-1">
                  <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                    <label for="admin_profile_photo" class="btn btn-sm btn-outline-primary mb-0">
                      <i class="bi bi-camera me-1"></i> Pilih Foto
                      <input type="file" id="admin_profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="d-none" />
                    </label>
                    <button type="button" id="admin-cancel-photo" class="btn btn-sm btn-outline-secondary d-none">
                      Batalkan Pilihan
                    </button>
                  </div>
                  <div class="form-text small text-secondary">
                    Format JPG, PNG, atau WebP. Maksimal 2 MB.
                  </div>
                  @error('profile_photo')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                  @enderror
                </div>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" id="admin_name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Masukkan nama lengkap admin" required />
                @error('name')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                <input type="email" id="admin_email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="contoh@sip.test" required />
                @error('email')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_phone_number" class="form-label fw-semibold">Nomor Telepon</label>
                <input type="text" id="admin_phone_number" name="phone_number" value="{{ old('phone_number') }}" class="form-control @error('phone_number') is-invalid @enderror" placeholder="Contoh: 081234567890" />
                @error('phone_number')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_address" class="form-label fw-semibold">Alamat</label>
                <input type="text" id="admin_address" name="address" value="{{ old('address') }}" class="form-control @error('address') is-invalid @enderror" placeholder="Alamat tempat tinggal / kantor" />
                @error('address')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_password" class="form-label fw-semibold">Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" id="admin_password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" required autocomplete="new-password" />
                @error('password')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" id="admin_password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi" required autocomplete="new-password" />
              </div>
            </div>

            <div class="mb-4">
              <div class="form-check form-switch">
                <input type="hidden" name="is_active" value="0" />
                <input class="form-check-input" type="checkbox" role="switch" id="admin_is_active" name="is_active" value="1" {{ old('_token') ? (old('is_active') ? 'checked' : '') : 'checked' }} />
                <label class="form-check-label fw-semibold" for="admin_is_active">
                  Status Akun Aktif
                </label>
              </div>
              <div class="form-text small text-secondary">
                Akun yang aktif dapat langsung masuk dan mengelola sistem perpustakaan.
              </div>
              @error('is_active')
                <div class="text-danger small mt-1">{{ $message }}</div>
              @enderror
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
              <a href="{{ route('admin.admins.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Batal
              </a>
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> Simpan Admin
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function() {
    const fileInput = document.getElementById('admin_profile_photo');
    const previewImg = document.getElementById('admin-photo-preview');
    const placeholder = document.getElementById('admin-photo-placeholder');
    const cancelBtn = document.getElementById('admin-cancel-photo');
    let objectUrl = null;

    if (fileInput) {
      fileInput.addEventListener('change', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }

        if (this.files && this.files[0]) {
          objectUrl = URL.createObjectURL(this.files[0]);
          previewImg.src = objectUrl;
          previewImg.classList.remove('d-none');
          placeholder.classList.add('d-none');
          cancelBtn.classList.remove('d-none');
        }
      });

      cancelBtn.addEventListener('click', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }
        fileInput.value = '';
        cancelBtn.classList.add('d-none');
        previewImg.src = '';
        previewImg.classList.add('d-none');
        placeholder.classList.remove('d-none');
      });
    }
  })();
</script>
@endpush

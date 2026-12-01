@extends('layouts.admin')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Saya')
@section('page_subtitle', 'Kelola informasi identitas administrator dan keamanan kata sandi')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" class="text-decoration-none">Dashboard</a></li>
  <li class="breadcrumb-item active" aria-current="page">Profil Saya</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12 col-lg-4">
      <div class="card border-0 shadow-sm text-center p-4 mb-4">
        @if ($user->profile_photo_url)
          <img src="{{ $user->profile_photo_url }}" alt="Foto profil {{ $user->name }}" class="rounded-circle shadow-sm mx-auto mb-3" style="width: 72px; height: 72px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
          <div class="rounded-circle bg-primary text-white align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 72px; height: 72px; font-size: 28px; font-weight: bold; display: none;">
            {{ $user->initial }}
          </div>
        @else
          <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 72px; height: 72px; font-size: 28px; font-weight: bold;">
            {{ $user->initial }}
          </div>
        @endif
        <h2 class="fs-5 fw-bold mb-1">{{ $user->name }}</h2>
        <p class="text-secondary small mb-2">{{ $user->email }}</p>
        <div class="d-flex justify-content-center gap-2 mb-3">
          <span class="badge text-bg-primary">Administrator</span>
          <span class="badge text-bg-success">Akun Aktif</span>
        </div>
        <div class="d-grid">
          <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
          </a>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-6 fw-bold mb-0">Rincian Identitas Akun</h3>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between py-2 px-3">
              <span class="text-secondary">ID Pengguna:</span>
              <span class="fw-semibold font-monospace">#{{ $user->id }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2 px-3">
              <span class="text-secondary">Peran Sistem:</span>
              <span class="fw-semibold">Administrator</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2 px-3">
              <span class="text-secondary">Hak Akses:</span>
              <span>Penuh (Katalog & Sirkulasi)</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2 px-3">
              <span class="text-secondary">Terdaftar Pada:</span>
              <span>{{ $user->created_at ? $user->created_at->format('d/m/Y') : '—' }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Informasi Profil</h2>
        </div>
        <div class="card-body">
          @if (session('profile_success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
              <i class="bi bi-check-circle-fill fs-5 me-2" aria-hidden="true"></i>
              <div>{{ session('profile_success') }}</div>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          @endif

          <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="mb-4 pb-3 border-bottom">
              <label class="form-label fw-semibold d-block">Foto Profil (Opsional)</label>
              <div class="d-flex align-items-center gap-3">
                <div class="position-relative" style="width: 64px; height: 64px;">
                  <img id="admin-photo-preview" src="{{ $user->profile_photo_url ?? '' }}" alt="Pratinjau foto profil" class="rounded-circle border shadow-sm w-100 h-100 {{ $user->profile_photo_url ? '' : 'd-none' }}" style="object-fit: cover;" onerror="this.classList.add('d-none'); document.getElementById('admin-photo-placeholder').classList.remove('d-none');" />
                  <div id="admin-photo-placeholder" class="rounded-circle bg-primary text-white align-items-center justify-content-center w-100 h-100 shadow-sm fw-bold fs-4 {{ $user->profile_photo_url ? 'd-none' : 'd-inline-flex' }}">
                    {{ $user->initial }}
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
                    @if ($user->profile_photo_path)
                      <div class="form-check ms-md-2 mt-1 mt-md-0">
                        <input class="form-check-input" type="checkbox" name="remove_profile_photo" id="admin_remove_photo" value="1" />
                        <label class="form-check-label small text-danger" for="admin_remove_photo">
                          <i class="bi bi-trash me-1"></i>Hapus Foto
                        </label>
                      </div>
                    @endif
                  </div>
                  <div class="form-text small text-secondary">
                    Format JPG, PNG, atau WebP. Maksimal 2 MB.
                  </div>
                  @if ($errors->updateProfile->has('profile_photo'))
                    <div class="text-danger small mt-1">{{ $errors->updateProfile->first('profile_photo') }}</div>
                  @endif
                </div>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" id="admin_name" name="name" value="{{ old('name', $user->name) }}" class="form-control {{ $errors->updateProfile->has('name') ? 'is-invalid' : '' }}" required />
                @if ($errors->updateProfile->has('name'))
                  <div class="invalid-feedback">{{ $errors->updateProfile->first('name') }}</div>
                @endif
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                <input type="email" id="admin_email" name="email" value="{{ old('email', $user->email) }}" class="form-control {{ $errors->updateProfile->has('email') ? 'is-invalid' : '' }}" required />
                @if ($errors->updateProfile->has('email'))
                  <div class="invalid-feedback">{{ $errors->updateProfile->first('email') }}</div>
                @endif
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_phone_number" class="form-label fw-semibold">Nomor Telepon</label>
                <input type="text" id="admin_phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" class="form-control {{ $errors->updateProfile->has('phone_number') ? 'is-invalid' : '' }}" placeholder="Contoh: 081234567890" />
                @if ($errors->updateProfile->has('phone_number'))
                  <div class="invalid-feedback">{{ $errors->updateProfile->first('phone_number') }}</div>
                @endif
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_address" class="form-label fw-semibold">Alamat</label>
                <input type="text" id="admin_address" name="address" value="{{ old('address', $user->address) }}" class="form-control {{ $errors->updateProfile->has('address') ? 'is-invalid' : '' }}" placeholder="Alamat domisili atau kantor" />
                @if ($errors->updateProfile->has('address'))
                  <div class="invalid-feedback">{{ $errors->updateProfile->first('address') }}</div>
                @endif
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_role_display" class="form-label fw-semibold">Peran Akun</label>
                <input type="text" id="admin_role_display" class="form-control bg-body-tertiary" value="Administrator" readonly disabled />
                <div class="form-text small">Peran ditentukan oleh sistem dan tidak dapat diubah mandiri.</div>
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_status_display" class="form-label fw-semibold">Status Akun</label>
                <input type="text" id="admin_status_display" class="form-control bg-body-tertiary" value="Aktif" readonly disabled />
                <div class="form-text small">Status akun hanya dapat dimodifikasi oleh sistem.</div>
              </div>
            </div>

            <div class="d-flex justify-content-end pt-3 border-top">
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> Simpan Profil
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Ubah Kata Sandi</h2>
        </div>
        <div class="card-body">
          @if (session('password_success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
              <i class="bi bi-check-circle-fill fs-5 me-2" aria-hidden="true"></i>
              <div>{{ session('password_success') }}</div>
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
          @endif

          <form method="POST" action="{{ route('admin.profile.password') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
              <label for="admin_current_password" class="form-label fw-semibold">Kata Sandi Saat Ini <span class="text-danger">*</span></label>
              <input type="password" id="admin_current_password" name="current_password" class="form-control {{ $errors->updatePassword->has('current_password') ? 'is-invalid' : '' }}" required autocomplete="current-password" placeholder="Masukkan kata sandi lama Anda" />
              @if ($errors->updatePassword->has('current_password'))
                <div class="invalid-feedback">{{ $errors->updatePassword->first('current_password') }}</div>
              @endif
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="admin_password" class="form-label fw-semibold">Kata Sandi Baru <span class="text-danger">*</span></label>
                <input type="password" id="admin_password" name="password" class="form-control {{ $errors->updatePassword->has('password') ? 'is-invalid' : '' }}" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
                @if ($errors->updatePassword->has('password'))
                  <div class="invalid-feedback">{{ $errors->updatePassword->first('password') }}</div>
                @endif
              </div>

              <div class="col-12 col-md-6">
                <label for="admin_password_confirmation" class="form-label fw-semibold">Ulangi Kata Sandi Baru <span class="text-danger">*</span></label>
                <input type="password" id="admin_password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password" placeholder="Ulangi kata sandi baru" />
              </div>
            </div>

            <div class="d-flex justify-content-end pt-3 border-top">
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-key me-1"></i> Ubah Password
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
    const removeCheckbox = document.getElementById('admin_remove_photo');
    const initialUrl = "{{ $user->profile_photo_url ?? '' }}";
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
          placeholder.classList.remove('d-inline-flex');
          placeholder.classList.add('d-none');
          cancelBtn.classList.remove('d-none');
          if (removeCheckbox) {
            removeCheckbox.checked = false;
          }
        }
      });

      cancelBtn.addEventListener('click', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }
        fileInput.value = '';
        cancelBtn.classList.add('d-none');
        if (initialUrl && (!removeCheckbox || !removeCheckbox.checked)) {
          previewImg.src = initialUrl;
          previewImg.classList.remove('d-none');
          placeholder.classList.remove('d-inline-flex');
          placeholder.classList.add('d-none');
        } else {
          previewImg.src = '';
          previewImg.classList.add('d-none');
          placeholder.classList.remove('d-none');
          placeholder.classList.add('d-inline-flex');
        }
      });

      if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function() {
          if (this.checked) {
            if (objectUrl) {
              URL.revokeObjectURL(objectUrl);
              objectUrl = null;
            }
            fileInput.value = '';
            cancelBtn.classList.add('d-none');
            previewImg.classList.add('d-none');
            placeholder.classList.remove('d-none');
            placeholder.classList.add('d-inline-flex');
          } else {
            if (initialUrl) {
              previewImg.src = initialUrl;
              previewImg.classList.remove('d-none');
              placeholder.classList.remove('d-inline-flex');
              placeholder.classList.add('d-none');
            }
          }
        });
      }
    }
  })();
</script>
@endpush

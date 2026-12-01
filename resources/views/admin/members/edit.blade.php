@extends('layouts.admin')

@section('title', 'Ubah Data Anggota')
@section('page_title', 'Ubah Data Anggota')
@section('page_subtitle', 'Perbarui data profil mahasiswa dan status keaktifan akun')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.anggota.index') }}" class="text-decoration-none">Anggota</a></li>
  <li class="breadcrumb-item active" aria-current="page">Ubah</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm max-w-4xl">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Formulir Ubah Anggota: {{ $member->user->name }}</h2>
    </div>

    <div class="card-body">
      <form method="POST" action="{{ route('admin.anggota.update', $member->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="mb-4 pb-3 border-bottom">
          <label class="form-label fw-semibold d-block">Foto Profil (Opsional)</label>
          <div class="d-flex align-items-center gap-3">
            <div class="position-relative" style="width: 64px; height: 64px;">
              @if ($member->user->profile_photo_url)
                <img src="{{ $member->user->profile_photo_url }}" alt="Foto profil {{ $member->user->name }}" class="rounded-circle border shadow-sm w-100 h-100" style="object-fit: cover;" />
              @else
                <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center w-100 h-100 shadow-sm fw-bold fs-4">
                  {{ $member->user->initial }}
                </div>
              @endif
            </div>

            <div class="flex-grow-1">
              <div class="d-flex flex-wrap gap-2 align-items-center mb-1">
                <label for="profile_photo" class="btn btn-sm btn-outline-primary mb-0">
                  <i class="bi bi-camera me-1"></i> Pilih Foto Baru
                  <input type="file" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="d-none" />
                </label>
                @if ($member->user->profile_photo_path)
                  <div class="form-check ms-md-2 mt-1 mt-md-0">
                    <input class="form-check-input" type="checkbox" name="remove_profile_photo" id="member_remove_photo" value="1" />
                    <label class="form-check-label small text-danger" for="member_remove_photo">
                      <i class="bi bi-trash me-1"></i> Hapus Foto
                    </label>
                  </div>
                @endif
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
            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" id="name" name="name" value="{{ old('name', $member->user->name) }}" class="form-control @error('name') is-invalid @enderror" required />
            @error('name')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
            <input type="email" id="email" name="email" value="{{ old('email', $member->user->email) }}" class="form-control @error('email') is-invalid @enderror" required />
            @error('email')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label for="student_number" class="form-label fw-semibold">NIM Mahasiswa <span class="text-danger">*</span></label>
            <input type="text" id="student_number" name="student_number" value="{{ old('student_number', $member->student_number) }}" class="form-control @error('student_number') is-invalid @enderror" required />
            @error('student_number')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-4">
            <label for="membership_number" class="form-label fw-semibold">Nomor Anggota <span class="text-danger">*</span></label>
            <input type="text" id="membership_number" name="membership_number" value="{{ old('membership_number', $member->membership_number) }}" class="form-control @error('membership_number') is-invalid @enderror" required />
            @error('membership_number')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-4">
            <label for="study_program" class="form-label fw-semibold">Program Studi</label>
            <input type="text" id="study_program" name="study_program" value="{{ old('study_program', $member->study_program) }}" class="form-control @error('study_program') is-invalid @enderror" />
            @error('study_program')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="phone_number" class="form-label fw-semibold">Nomor Telepon</label>
            <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $member->phone_number) }}" class="form-control @error('phone_number') is-invalid @enderror" />
            @error('phone_number')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="address" class="form-label fw-semibold">Alamat</label>
            <input type="text" id="address" name="address" value="{{ old('address', $member->address) }}" class="form-control @error('address') is-invalid @enderror" />
            @error('address')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="alert alert-info small mb-3">
          <i class="bi bi-shield-lock me-1"></i> Kosongkan kolom kata sandi di bawah jika tidak ingin mengubah kata sandi akun anggota ini.
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="password" class="form-label fw-semibold">Kata Sandi Baru</label>
            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Isi hanya jika ingin mereset password" />
            @error('password')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="password_confirmation" class="form-label fw-semibold">Ulangi Kata Sandi Baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" placeholder="Ulangi kata sandi baru" />
          </div>
        </div>

        <div class="form-check form-switch mb-4">
          <input type="hidden" name="is_active" value="0" />
          <input class="form-check-input @error('is_active') is-invalid @enderror" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ (string) old('is_active', $member->user->is_active ? '1' : '0') === '1' ? 'checked' : '' }} />
          <label class="form-check-label fw-semibold" for="is_active">Status akun aktif (bisa melakukan peminjaman buku)</label>
          @error('is_active')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection

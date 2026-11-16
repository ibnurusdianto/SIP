@extends('layouts.admin')

@section('title', 'Detail Admin')
@section('page_title', 'Detail Admin')
@section('page_subtitle', 'Informasi lengkap akun administrator perpustakaan')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.admins.index') }}" class="text-decoration-none">Data Admin</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ $admin->name }}</li>
@endsection

@section('content')
  @php
    $isSelf = (int) $admin->id === (int) auth()->id();
  @endphp

  <div class="row g-4">
    <div class="col-12 col-lg-4">
      <div class="card border-0 shadow-sm text-center p-4 mb-4">
        @if ($admin->profile_photo_url)
          <img src="{{ $admin->profile_photo_url }}" alt="Foto profil {{ $admin->name }}" class="rounded-circle shadow-sm mx-auto mb-3" style="width: 80px; height: 80px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
          <div class="rounded-circle bg-primary text-white align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 80px; height: 80px; font-size: 32px; font-weight: bold; display: none;">
            {{ $admin->initial }}
          </div>
        @else
          <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mx-auto mb-3 shadow-sm" style="width: 80px; height: 80px; font-size: 32px; font-weight: bold;">
            {{ $admin->initial }}
          </div>
        @endif

        <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
          <h2 class="fs-5 fw-bold mb-0">{{ $admin->name }}</h2>
          @if ($isSelf)
            <span class="badge text-bg-info text-white" style="font-size: 0.7rem;">Akun Anda</span>
          @endif
        </div>
        <p class="text-secondary small mb-3">{{ $admin->email }}</p>

        <div class="d-flex justify-content-center gap-2 mb-4">
          <span class="badge text-bg-primary">Administrator</span>
          @if ($admin->is_active)
            <span class="badge text-bg-success">Aktif</span>
          @else
            <span class="badge text-bg-secondary">Nonaktif</span>
          @endif
        </div>

        <div class="d-grid gap-2">
          <a href="{{ route('admin.admins.edit', $admin->id) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Ubah Data Admin
          </a>
          @if (! $isSelf)
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteDetailModal">
              <i class="bi bi-trash me-1"></i> Hapus / Nonaktifkan
            </button>

            <div class="modal fade" id="deleteDetailModal" tabindex="-1" aria-labelledby="deleteDetailModalLabel" aria-hidden="true">
              <div class="modal-dialog text-start">
                <div class="modal-content">
                  <div class="modal-header">
                    <h3 class="modal-title fs-5" id="deleteDetailModalLabel">Konfirmasi Hapus / Arsip Admin</h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                  </div>
                  <div class="modal-body">
                    <p class="mb-2">Apakah Anda yakin ingin menghapus atau menonaktifkan akun administrator <strong>{{ $admin->name }}</strong> ({{ $admin->email }})?</p>
                    <div class="alert alert-warning small mb-0">
                      <i class="bi bi-info-circle me-1"></i> Admin yang memiliki riwayat aktivitas transaksi peminjaman akan dinonaktifkan secara aman untuk melindungi arsip transaksi. Akun tanpa riwayat transaksi akan dihapus permanen.
                    </div>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <form action="{{ route('admin.admins.destroy', $admin->id) }}" method="POST" class="d-inline">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger btn-sm">Ya, Lanjutkan</button>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          @endif
          <a href="{{ route('admin.admins.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
          </a>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-6 fw-bold mb-0">Rincian Informasi Akun</h3>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">ID Pengguna</span>
              <span class="fw-semibold font-monospace">#{{ $admin->id }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Nama Lengkap</span>
              <span class="fw-semibold">{{ $admin->name }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Alamat Email</span>
              <span class="fw-semibold">{{ $admin->email }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Nomor Telepon</span>
              <span>{{ $admin->phone_number ?: '—' }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Alamat</span>
              <span>{{ $admin->address ?: '—' }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Peran Akun</span>
              <span class="badge text-bg-primary">Administrator</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Status Keaktifan</span>
              @if ($admin->is_active)
                <span class="badge text-bg-success">Aktif</span>
              @else
                <span class="badge text-bg-secondary">Nonaktif</span>
              @endif
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Tanggal Terdaftar</span>
              <span>{{ $admin->created_at ? $admin->created_at->format('d/m/Y H:i') : '—' }}</span>
            </li>
            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center py-3 px-4">
              <span class="text-secondary">Terakhir Diperbarui</span>
              <span>{{ $admin->updated_at ? $admin->updated_at->format('d/m/Y H:i') : '—' }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
@endsection

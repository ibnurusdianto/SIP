@extends('layouts.admin')

@section('title', 'Data Admin')
@section('page_title', 'Data Admin')
@section('page_subtitle', 'Kelola akun administrator, hak akses, dan status keaktifan pengguna')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Data Admin</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.admins.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama atau email admin..." />
          </div>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <select name="status" class="form-select">
            <option value="">Semua Status Akun</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
          </select>
        </div>

        <div class="col-6 col-sm-3 col-md-2">
          <select name="per_page" class="form-select" aria-label="Jumlah data per halaman">
            @foreach ([10, 25, 50] as $size)
              <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }} / hal</option>
            @endforeach
          </select>
        </div>

        <div class="col-6 col-sm-3 col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-funnel me-1"></i> Filter
          </button>
          @if (request()->hasAny(['search', 'status', 'per_page']))
            <a href="{{ route('admin.admins.index') }}" class="btn btn-outline-secondary" title="Reset Filter" aria-label="Reset Filter">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Administrator</h2>
      <a href="{{ route('admin.admins.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-person-plus"></i>
        <span>Tambah Admin</span>
      </a>
    </div>

    <div class="card-body p-0">
      @if ($admins->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Profil</th>
                <th scope="col">Nama & Email</th>
                <th scope="col">Nomor Telepon</th>
                <th scope="col">Status Akun</th>
                <th scope="col">Tanggal Dibuat</th>
                <th scope="col" class="text-end" style="width: 190px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($admins as $index => $admin)
                @php
                  $isSelf = (int) $admin->id === (int) auth()->id();
                @endphp
                <tr>
                  <td class="text-center text-secondary small">{{ $admins->firstItem() + $index }}</td>
                  <td style="width: 56px;">
                    @if ($admin->profile_photo_url)
                      <img src="{{ $admin->profile_photo_url }}" alt="" class="rounded-circle shadow-xs" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
                      <span class="rounded-circle bg-primary text-white align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 14px; font-weight: bold; display: none;">
                        {{ $admin->initial }}
                      </span>
                    @else
                      <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; font-size: 14px; font-weight: bold;">
                        {{ $admin->initial }}
                      </span>
                    @endif
                  </td>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="fw-bold text-body">{{ $admin->name }}</span>
                      @if ($isSelf)
                        <span class="badge text-bg-info text-white" style="font-size: 0.7rem;">Akun Anda</span>
                      @endif
                    </div>
                    <div class="text-secondary small">{{ $admin->email }}</div>
                  </td>
                  <td class="small">{{ $admin->phone_number ?: '—' }}</td>
                  <td>
                    @if ($admin->is_active)
                      <span class="badge text-bg-success">Aktif</span>
                    @else
                      <span class="badge text-bg-secondary">Nonaktif</span>
                    @endif
                  </td>
                  <td class="small text-secondary">{{ $admin->created_at ? $admin->created_at->format('d/m/Y') : '—' }}</td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Aksi Admin">
                      <a href="{{ route('admin.admins.show', $admin->id) }}" class="btn btn-outline-secondary" title="Detail Admin" aria-label="Detail Admin {{ $admin->name }}">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="{{ route('admin.admins.edit', $admin->id) }}" class="btn btn-outline-primary" title="Ubah Admin" aria-label="Ubah Admin {{ $admin->name }}">
                        <i class="bi bi-pencil"></i>
                      </a>

                      @if (! $isSelf)
                        <form action="{{ route('admin.admins.toggle-status', $admin->id) }}" method="POST" class="d-inline">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn {{ $admin->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $admin->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}" aria-label="{{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $admin->name }}">
                            <i class="bi {{ $admin->is_active ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                          </button>
                        </form>
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAdminModal-{{ $admin->id }}" title="Hapus atau Nonaktifkan Admin" aria-label="Hapus atau Nonaktifkan Admin {{ $admin->name }}">
                          <i class="bi bi-trash"></i>
                        </button>
                      @else
                        <button type="button" class="btn btn-outline-secondary disabled" title="Anda tidak dapat menonaktifkan akun sendiri" aria-label="Tidak dapat menonaktifkan akun sendiri" disabled>
                          <i class="bi bi-person-slash"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary disabled" title="Anda tidak dapat menghapus akun sendiri" aria-label="Tidak dapat menghapus akun sendiri" disabled>
                          <i class="bi bi-trash"></i>
                        </button>
                      @endif
                    </div>

                    @if (! $isSelf)
                      <div class="modal fade" id="deleteAdminModal-{{ $admin->id }}" tabindex="-1" aria-labelledby="deleteAdminModalLabel-{{ $admin->id }}" aria-hidden="true">
                        <div class="modal-dialog text-start">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h3 class="modal-title fs-5" id="deleteAdminModalLabel-{{ $admin->id }}">Konfirmasi Hapus / Arsip Admin</h3>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                              <p class="mb-2">Apakah Anda yakin ingin menghapus atau menonaktifkan akun administrator <strong>{{ $admin->name }}</strong> ({{ $admin->email }})?</p>
                              <div class="alert alert-warning small mb-0">
                                <i class="bi bi-info-circle me-1"></i> Admin yang memiliki riwayat aktivitas transaksi atau sirkulasi perpustakaan akan dinonaktifkan (diarsipkan) secara aman untuk melindungi arsip transaksi. Akun tanpa riwayat transaksi akan dihapus permanen.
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
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="text-secondary small">
            Menampilkan {{ $admins->firstItem() ?? 0 }} - {{ $admins->lastItem() ?? 0 }} dari {{ $admins->total() }} admin
          </div>
          {{ $admins->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-person-badge fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Admin Ditemukan</h3>
          <p class="small mb-3">Tidak ada data administrator yang cocok dengan kriteria pencarian.</p>
          <a href="{{ route('admin.admins.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-person-plus me-1"></i> Tambah Admin Baru
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Kelola Data Anggota')
@section('page_title', 'Kelola Data Anggota')
@section('page_subtitle', 'Daftar mahasiswa terdaftar, nomor keanggotaan (NIM), dan status akun')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Anggota</li>
@endsection

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="{{ route('admin.anggota.index') }}">
          <i class="bi bi-people me-1"></i> Anggota Aktif & Nonaktif
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="{{ route('admin.anggota.archive-index') }}">
          <i class="bi bi-archive me-1"></i> Arsip Anggota
          @if (isset($archivedCount) && $archivedCount > 0)
            <span class="badge text-bg-secondary ms-1">{{ $archivedCount }}</span>
          @endif
        </a>
      </li>
    </ul>

    <a href="{{ route('admin.anggota.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
      <i class="bi bi-person-plus"></i>
      <span>Tambah Anggota</span>
    </a>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.anggota.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama, NIM, email, atau program studi..." />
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
            <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Anggota Mahasiswa</h2>
    </div>

    <div class="card-body p-0">
      @if ($members->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Nama & Email</th>
                <th scope="col">NIM / No. Anggota</th>
                <th scope="col">Program Studi</th>
                <th scope="col">No. Telepon</th>
                <th scope="col" class="text-center">Pinjaman Aktif</th>
                <th scope="col">Status Akun</th>
                <th scope="col" class="text-end" style="width: 190px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($members as $index => $member)
                <tr>
                  <td class="text-center text-secondary small">{{ $members->firstItem() + $index }}</td>
                  <td>
                    <div class="fw-bold text-body">{{ $member->user->name ?? '—' }}</div>
                    <div class="text-secondary small">{{ $member->user->email ?? '—' }}</div>
                  </td>
                  <td>
                    <div class="fw-semibold font-monospace">{{ $member->student_number }}</div>
                    @if ($member->membership_number && $member->membership_number !== $member->student_number)
                      <div class="text-secondary small">ID: {{ $member->membership_number }}</div>
                    @endif
                  </td>
                  <td>{{ $member->study_program ?? '—' }}</td>
                  <td class="small">{{ $member->phone_number ?? '—' }}</td>
                  <td class="text-center">
                    @php
                      $activeCount = $member->active_loans_count;
                    @endphp
                    @if ($activeCount > 0)
                      <span class="badge text-bg-warning text-dark">{{ $activeCount }} buku</span>
                    @else
                      <span class="badge text-bg-light border text-secondary">0 buku</span>
                    @endif
                  </td>
                  <td>
                    @if ($member->user->is_active)
                      <span class="badge text-bg-success">Aktif</span>
                    @else
                      <span class="badge text-bg-secondary">Nonaktif</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="{{ route('admin.anggota.show', $member->id) }}" class="btn btn-outline-secondary" title="Detail">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="{{ route('admin.anggota.edit', $member->id) }}" class="btn btn-outline-primary" title="Ubah">
                        <i class="bi bi-pencil"></i>
                      </a>

                      @if ($member->user->is_active)
                        <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#deactivateMemberModal-{{ $member->id }}" title="Nonaktifkan Akun">
                          <i class="bi bi-person-slash"></i>
                        </button>
                      @else
                        <form action="{{ route('admin.anggota.activate', $member->id) }}" method="POST" class="d-inline">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn btn-outline-success" title="Aktifkan Akun">
                            <i class="bi bi-person-check"></i>
                          </button>
                        </form>
                      @endif

                      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#archiveMemberModal-{{ $member->id }}" title="Arsipkan Anggota">
                        <i class="bi bi-archive"></i>
                      </button>
                    </div>

                    @if ($member->user->is_active)
                      <div class="modal fade" id="deactivateMemberModal-{{ $member->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog text-start">
                          <div class="modal-content">
                            <div class="modal-header">
                              <h3 class="modal-title fs-5">Konfirmasi Nonaktifkan Akun</h3>
                              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                              Nonaktifkan akun <strong>{{ $member->user->name }}</strong> (NIM: {{ $member->student_number }})? Anggota tidak dapat membuat peminjaman baru. Data dan riwayat tetap tersedia.
                            </div>
                            <div class="modal-footer">
                              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                              <form action="{{ route('admin.anggota.deactivate', $member->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-warning btn-sm">Ya, Nonaktifkan</button>
                              </form>
                            </div>
                          </div>
                        </div>
                      </div>
                    @endif

                    <div class="modal fade" id="archiveMemberModal-{{ $member->id }}" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog text-start">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h3 class="modal-title fs-5">Konfirmasi Arsipkan Anggota</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                          </div>
                          <div class="modal-body">
                            Arsipkan anggota <strong>{{ $member->user->name }}</strong> (NIM: {{ $member->student_number }})? Anggota akan dikeluarkan dari daftar utama. Data dan riwayat transaksi tetap tersimpan.
                            @if ($member->active_loans_count > 0)
                              <div class="alert alert-danger small mt-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i> Anggota tidak dapat diarsipkan karena masih memiliki {{ $member->active_loans_count }} peminjaman aktif. Selesaikan peminjaman terlebih dahulu.
                              </div>
                            @endif
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            @if ($member->active_loans_count > 0)
                              <button type="button" class="btn btn-danger btn-sm" disabled>Ya, Arsipkan</button>
                            @else
                              <form action="{{ route('admin.anggota.archive', $member->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">Ya, Arsipkan</button>
                              </form>
                            @endif
                          </div>
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="text-secondary small">
            Menampilkan {{ $members->firstItem() ?? 0 }} - {{ $members->lastItem() ?? 0 }} dari {{ $members->total() }} anggota
          </div>
          {{ $members->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-people fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Anggota Ditemukan</h3>
          <p class="small mb-3">Tidak ada data anggota mahasiswa yang cocok dengan kriteria pencarian.</p>
          <a href="{{ route('admin.anggota.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-person-plus me-1"></i> Daftarkan Anggota Baru
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

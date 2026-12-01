@extends('layouts.admin')

@section('title', 'Arsip Anggota Perpustakaan')
@section('page_title', 'Arsip Anggota Perpustakaan')
@section('page_subtitle', 'Daftar anggota mahasiswa yang telah diarsipkan dari daftar utama')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.anggota.index') }}" class="text-decoration-none">Anggota</a></li>
  <li class="breadcrumb-item active" aria-current="page">Arsip</li>
@endsection

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a class="nav-link" href="{{ route('admin.anggota.index') }}">
          <i class="bi bi-people me-1"></i> Anggota Aktif & Nonaktif
          @if (isset($activeCount) && $activeCount > 0)
            <span class="badge text-bg-light border text-secondary ms-1">{{ $activeCount }}</span>
          @endif
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="{{ route('admin.anggota.archive-index') }}">
          <i class="bi bi-archive me-1"></i> Arsip Anggota
          <span class="badge text-bg-secondary ms-1">{{ $members->total() }}</span>
        </a>
      </li>
    </ul>

    <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Daftar Anggota</span>
    </a>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.anggota.archive-index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-7">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama, NIM, email, atau program studi dalam arsip..." />
          </div>
        </div>

        <div class="col-6 col-md-2">
          <select name="per_page" class="form-select" aria-label="Jumlah data per halaman">
            @foreach ([10, 25, 50] as $size)
              <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }} / hal</option>
            @endforeach
          </select>
        </div>

        <div class="col-6 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-search me-1"></i> Cari Arsip
          </button>
          @if (request()->hasAny(['search', 'per_page']))
            <a href="{{ route('admin.anggota.archive-index') }}" class="btn btn-outline-secondary" title="Reset Pencarian">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Anggota dalam Arsip</h2>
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
                <th scope="col">Tanggal Diarsipkan</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end" style="width: 140px;">Aksi</th>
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
                  <td class="small text-secondary">
                    @if ($member->deleted_at)
                      <div>{{ $member->deleted_at->translatedFormat('d M Y') }}</div>
                      <div class="small opacity-75">{{ $member->deleted_at->format('H:i') }} WIB</div>
                    @else
                      —
                    @endif
                  </td>
                  <td>
                    <span class="badge text-bg-dark">Diarsipkan</span>
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="{{ route('admin.anggota.show', $member->id) }}" class="btn btn-outline-secondary" title="Detail Riwayat">
                        <i class="bi bi-eye"></i>
                      </a>
                      <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#restoreMemberModal-{{ $member->id }}" title="Pulihkan Anggota">
                        <i class="bi bi-arrow-counterclockwise"></i>
                      </button>
                    </div>

                    <div class="modal fade" id="restoreMemberModal-{{ $member->id }}" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog text-start">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h3 class="modal-title fs-5">Konfirmasi Pulihkan Anggota</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                          </div>
                          <div class="modal-body">
                            Pulihkan anggota <strong>{{ $member->user->name }}</strong> ke daftar utama? Akun akan tetap nonaktif hingga diaktifkan kembali.
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <form action="{{ route('admin.anggota.restore', $member->id) }}" method="POST" class="d-inline">
                              @csrf
                              <button type="submit" class="btn btn-primary btn-sm">Ya, Pulihkan</button>
                            </form>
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
            Menampilkan {{ $members->firstItem() ?? 0 }} - {{ $members->lastItem() ?? 0 }} dari {{ $members->total() }} anggota dalam arsip
          </div>
          {{ $members->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-archive fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Anggota dalam Arsip</h3>
          <p class="small mb-3">Belum ada data anggota mahasiswa yang diarsipkan atau tidak ada yang cocok dengan pencarian.</p>
          <a href="{{ route('admin.anggota.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-left me-1"></i> Lihat Daftar Anggota Utama
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

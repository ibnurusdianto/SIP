@extends('layouts.admin')

@section('title', 'Pengembalian Buku')
@section('page_title', 'Pengembalian Buku')
@section('page_subtitle', 'Verifikasi pengembalian fisik buku dari anggota, hitung denda final, dan kembalikan stok')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Pengembalian</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.pengembalian.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-7">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kode transaksi, NIM, nama anggota, judul buku yang sedang dipinjam..." />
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
            <i class="bi bi-funnel me-1"></i> Cari Peminjaman Aktif
          </button>
          @if (request()->hasAny(['search', 'per_page']))
            <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-outline-secondary" title="Reset Pencarian">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Peminjaman Aktif yang Siap Dikembalikan</h2>
    </div>

    <div class="card-body p-0">
      @if ($activeLoans->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Kode Transaksi</th>
                <th scope="col">Nama Anggota (NIM)</th>
                <th scope="col">Judul Buku</th>
                <th scope="col">Tgl Pinjam</th>
                <th scope="col">Batas Kembali</th>
                <th scope="col">Status Keterlambatan</th>
                <th scope="col">Estimasi Denda</th>
                <th scope="col" class="text-end" style="width: 170px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($activeLoans as $index => $item)
                <tr class="{{ $item->is_overdue ? 'table-danger-subtle' : '' }}">
                  <td class="text-center text-secondary small">{{ $activeLoans->firstItem() + $index }}</td>
                  <td class="font-monospace fw-semibold">{{ $item->loan->loan_code }}</td>
                  <td>
                    <div class="fw-bold">{{ $item->loan->member->user->name ?? '—' }}</div>
                    <div class="text-secondary small">NIM: {{ $item->loan->member->student_number ?? '—' }}</div>
                  </td>
                  <td>
                    <div class="fw-medium text-truncate" style="max-width: 220px;" title="{{ $item->book->title ?? '' }}">
                      {{ $item->book->title ?? '—' }}
                    </div>
                    <div class="text-secondary small font-monospace">{{ $item->book->book_code ?? '' }}</div>
                  </td>
                  <td class="small">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                  <td class="small fw-semibold">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                  <td>
                    @if ($item->is_overdue)
                      <span class="badge text-bg-danger d-inline-flex align-items-center gap-1">
                        <i class="bi bi-clock-history"></i> Terlambat {{ $item->days_late }} hari
                      </span>
                    @else
                      <span class="badge text-bg-primary">Tepat Waktu</span>
                    @endif
                  </td>
                  <td>
                    @php
                      $fine = $item->calculated_fine;
                    @endphp
                    @if ($fine > 0)
                      <span class="text-danger fw-bold">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                    @else
                      <span class="text-success small">Rp 0</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <a href="{{ route('admin.pengembalian.create', $item->id) }}" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1">
                      <i class="bi bi-box-arrow-in-left"></i>
                      <span>Proses Kembali</span>
                    </a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="text-secondary small">
            Menampilkan {{ $activeLoans->firstItem() ?? 0 }} - {{ $activeLoans->lastItem() ?? 0 }} dari {{ $activeLoans->total() }} transaksi aktif
          </div>
          {{ $activeLoans->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-check-circle fs-1 text-success mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Peminjaman Aktif</h3>
          <p class="small mb-0">Semua buku saat ini sedang berada di rak perpustakaan atau tidak ada peminjaman aktif yang menunggu dikembalikan.</p>
        </div>
      @endif
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Transaksi Peminjaman')
@section('page_title', 'Transaksi Peminjaman Buku')
@section('page_subtitle', 'Pantau seluruh sirkulasi peminjaman buku, batas tanggal kembali, dan status denda')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Peminjaman</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.peminjaman.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kode transaksi, NIM, nama anggota, judul buku..." />
          </div>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <select name="status" class="form-select">
            <option value="">Semua Status Transaksi</option>
            <option value="borrowed" {{ request('status') === 'borrowed' ? 'selected' : '' }}>Sedang Dipinjam (Aktif)</option>
            <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Terlambat</option>
            <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Selesai / Dikembalikan</option>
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
            <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Seluruh Peminjaman</h2>
      <div class="d-flex flex-wrap gap-2">
        <form action="{{ route('admin.peminjaman.reminders') }}" method="POST" class="d-inline">
          @csrf
          <button type="submit" class="btn btn-outline-danger d-inline-flex align-items-center gap-1">
            <i class="bi bi-bell"></i>
            <span>Kirim Pengingat Terlambat</span>
          </button>
        </form>
        <a href="{{ route('admin.peminjaman.create') }}" class="btn btn-warning text-dark d-inline-flex align-items-center gap-1">
          <i class="bi bi-plus-circle"></i>
          <span>Pinjamkan Buku</span>
        </a>
      </div>
    </div>

    <div class="card-body p-0">
      @if ($loans->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Kode Transaksi</th>
                <th scope="col">Peminjam</th>
                <th scope="col">Buku</th>
                <th scope="col">Tgl Pinjam</th>
                <th scope="col">Jatuh Tempo</th>
                <th scope="col">Status</th>
                <th scope="col">Denda</th>
                <th scope="col" class="text-end" style="width: 140px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($loans as $index => $item)
                <tr>
                  <td class="text-center text-secondary small">{{ $loans->firstItem() + $index }}</td>
                  <td>
                    <span class="font-monospace fw-semibold">{{ $item->loan->loan_code }}</span>
                    <div class="text-secondary small">{{ $item->created_at->format('d/m/Y H:i') }}</div>
                  </td>
                  <td>
                    <div class="fw-bold text-body">{{ $item->loan->member->user->name ?? '—' }}</div>
                    <div class="text-secondary small">NIM: {{ $item->loan->member->student_number ?? '—' }}</div>
                  </td>
                  <td>
                    <div class="text-body fw-medium text-truncate" style="max-width: 200px;" title="{{ $item->book->title ?? '' }}">
                      {{ $item->book->title ?? '—' }}
                    </div>
                    <div class="text-secondary small font-monospace">{{ $item->book->book_code ?? '' }}</div>
                  </td>
                  <td class="small">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                  <td class="small">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                  <td>
                    @if ($item->status === 'returned')
                      <span class="badge text-bg-success">Dikembalikan</span>
                    @elseif ($item->is_overdue)
                      <span class="badge text-bg-danger">Terlambat ({{ $item->days_late }} hari)</span>
                    @else
                      <span class="badge text-bg-primary">Dipinjam</span>
                    @endif
                  </td>
                  <td>
                    @php
                      $fineAmount = $item->calculated_fine;
                    @endphp
                    @if ($fineAmount > 0)
                      <span class="text-danger fw-bold">Rp {{ number_format($fineAmount, 0, ',', '.') }}</span>
                      @if ($item->status === 'returned' && $item->fine)
                        <div>
                          <span class="badge {{ $item->fine->payment_status === 'paid' ? 'text-bg-success' : 'text-bg-warning text-dark' }}" style="font-size: 0.68rem;">
                            {{ $item->fine->payment_status === 'paid' ? 'Lunas' : 'Belum Lunas' }}
                          </span>
                        </div>
                      @endif
                    @else
                      <span class="text-secondary small">Rp 0</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="{{ route('admin.peminjaman.show', $item->id) }}" class="btn btn-outline-secondary" title="Detail">
                        <i class="bi bi-eye"></i>
                      </a>
                      @if ($item->status === 'borrowed')
                        <a href="{{ route('admin.pengembalian.create', $item->id) }}" class="btn btn-outline-success" title="Proses Pengembalian">
                          <i class="bi bi-box-arrow-in-left"></i>
                        </a>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="text-secondary small">
            Menampilkan {{ $loans->firstItem() ?? 0 }} - {{ $loans->lastItem() ?? 0 }} dari {{ $loans->total() }} transaksi
          </div>
          {{ $loans->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-arrow-left-right fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Transaksi Ditemukan</h3>
          <p class="small mb-3">Tidak ada data transaksi peminjaman yang cocok dengan filter yang dipilih.</p>
          <a href="{{ route('admin.peminjaman.create') }}" class="btn btn-sm btn-warning text-dark">
            <i class="bi bi-plus-circle me-1"></i> Buat Peminjaman Baru
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

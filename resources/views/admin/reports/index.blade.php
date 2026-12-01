@extends('layouts.admin')

@section('title', 'Laporan Peminjaman')
@section('page_title', 'Laporan Peminjaman Perpustakaan')
@section('page_subtitle', 'Filter periode sirkulasi, pratinjau rekapitulasi transaksi, dan ekspor laporan resmi format PDF')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Laporan</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Filter Parameter Laporan</h2>
    </div>
    <div class="card-body">
      <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-3">
        <div class="col-12 col-sm-6 col-md-3">
          <label for="start_date" class="form-label small fw-semibold">Rentang Dari Tanggal</label>
          <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="form-control" />
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label for="end_date" class="form-label small fw-semibold">Sampai Tanggal</label>
          <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="form-control @error('end_date') is-invalid @enderror" />
          @error('end_date')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label for="member_id" class="form-label small fw-semibold">Anggota Peminjam</label>
          <select id="member_id" name="member_id" class="form-select">
            <option value="">Semua Anggota</option>
            @foreach ($members as $m)
              <option value="{{ $m->id }}" {{ request('member_id') == $m->id ? 'selected' : '' }}>
                {{ $m->user->name }} ({{ $m->student_number }})
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <label for="status" class="form-label small fw-semibold">Status Transaksi</label>
          <select id="status" name="status" class="form-select">
            <option value="all" {{ request('status') === 'all' ? 'selected' : '' }}>Semua Status</option>
            <option value="borrowed" {{ request('status') === 'borrowed' ? 'selected' : '' }}>Sedang Dipinjam</option>
            <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Terlambat</option>
            <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Selesai (Dikembalikan)</option>
          </select>
        </div>

        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <select name="per_page" class="form-select" aria-label="Jumlah data per halaman" style="width: auto;">
              @foreach ([10, 15, 25, 50] as $size)
                <option value="{{ $size }}" {{ (int) request('per_page', 15) === $size ? 'selected' : '' }}>{{ $size }} / hal</option>
              @endforeach
            </select>
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-funnel me-1"></i> Terapkan Filter
            </button>
            @if (request()->hasAny(['start_date', 'end_date', 'member_id', 'status', 'per_page']))
              <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
              </a>
            @endif
          </div>

          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.laporan.csv', request()->all()) }}" class="btn btn-outline-success d-inline-flex align-items-center gap-2">
              <i class="bi bi-filetype-csv"></i>
              <span>Ekspor CSV</span>
            </a>
            <a href="{{ route('admin.laporan.pdf', request()->all()) }}" class="btn btn-danger d-inline-flex align-items-center gap-2">
              <i class="bi bi-file-earmark-pdf"></i>
              <span>Ekspor Laporan PDF</span>
            </a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
      <div class="card border-0 shadow-sm p-3">
        <span class="text-secondary small text-uppercase fw-semibold">Total Transaksi Sesuai Filter</span>
        <div class="fs-4 fw-bold text-body mt-1">{{ $totalTransactions }} Transaksi</div>
      </div>
    </div>

    <div class="col-12 col-sm-4">
      <div class="card border-0 shadow-sm p-3 border-start border-success border-4">
        <span class="text-secondary small text-uppercase fw-semibold">Total Denda Final (Tercatat)</span>
        <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($totalFinalFine, 0, ',', '.') }}</div>
        <span class="small text-secondary">Dari transaksi yang sudah selesai/dikembalikan</span>
      </div>
    </div>

    <div class="col-12 col-sm-4">
      <div class="card border-0 shadow-sm p-3 border-start border-warning border-4">
        <span class="text-secondary small text-uppercase fw-semibold">Estimasi Denda Berjalan</span>
        <div class="fs-4 fw-bold text-warning mt-1">Rp {{ number_format($totalOngoingEstimatedFine, 0, ',', '.') }}</div>
        <span class="small text-secondary">Akumulasi transaksi aktif yang terlambat</span>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Pratinjau Data Laporan</h2>
      <span class="badge text-bg-light border text-secondary">{{ $totalTransactions }} Data Ditemukan</span>
    </div>

    <div class="card-body p-0">
      @if ($reportItems->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 45px;">No.</th>
                <th scope="col">Kode Transaksi</th>
                <th scope="col">Nama Anggota (NIM)</th>
                <th scope="col">Kode & Judul Buku</th>
                <th scope="col">Tgl Pinjam</th>
                <th scope="col">Jatuh Tempo</th>
                <th scope="col">Tgl Kembali</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-center">Hari Terlambat</th>
                <th scope="col" class="text-end">Denda</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($reportItems as $index => $item)
                <tr>
                  <td class="text-center text-secondary small">{{ $reportItems->firstItem() + $index }}</td>
                  <td class="font-monospace fw-semibold small">{{ $item->loan->loan_code }}</td>
                  <td>
                    <div class="fw-semibold">{{ $item->loan->member->user->name ?? '—' }}</div>
                    <div class="text-secondary small">NIM: {{ $item->loan->member->student_number ?? '—' }}</div>
                  </td>
                  <td>
                    <div class="fw-medium text-truncate" style="max-width: 220px;" title="{{ $item->book->title ?? '' }}">
                      {{ $item->book->title ?? '—' }}
                    </div>
                    <div class="text-secondary small font-monospace">{{ $item->book->book_code ?? '' }}</div>
                  </td>
                  <td class="small">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                  <td class="small">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                  <td class="small">{{ $item->returned_at ? $item->returned_at->format('d/m/Y') : '—' }}</td>
                  <td>
                    @if ($item->status === 'returned')
                      <span class="badge text-bg-success">Dikembalikan</span>
                    @elseif ($item->is_overdue)
                      <span class="badge text-bg-danger">Terlambat</span>
                    @else
                      <span class="badge text-bg-primary">Dipinjam</span>
                    @endif
                  </td>
                  <td class="text-center">
                    {{ $item->days_late > 0 ? $item->days_late . ' hari' : '—' }}
                  </td>
                  <td class="text-end">
                    @php
                      $fine = $item->calculated_fine;
                    @endphp
                    @if ($fine > 0)
                      <span class="text-danger fw-bold">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                    @else
                      <span class="text-secondary small">Rp 0</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="text-secondary small">
            Menampilkan {{ $reportItems->firstItem() ?? 0 }} - {{ $reportItems->lastItem() ?? 0 }} dari {{ $reportItems->total() }} transaksi
          </div>
          {{ $reportItems->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-file-earmark-x fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Transaksi Sesuai Filter</h3>
          <p class="small mb-0">Coba ubah rentang tanggal atau filter status transaksi di atas.</p>
        </div>
      @endif
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Denda & Pembayaran')
@section('page_title', 'Denda & Pembayaran')
@section('page_subtitle', 'Pantau tagihan denda keterlambatan dan konfirmasi pelunasan pembayaran anggota')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Denda</li>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm p-3 border-start border-danger border-4 h-100">
        <span class="text-secondary small text-uppercase fw-semibold">Tagihan Belum Lunas</span>
        <div class="fs-4 fw-bold text-danger mt-1">Rp {{ number_format($unpaidTotal, 0, ',', '.') }}</div>
        <span class="small text-secondary">{{ $unpaidCount }} transaksi menunggu pembayaran</span>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm p-3 border-start border-success border-4 h-100">
        <span class="text-secondary small text-uppercase fw-semibold">Total Denda Lunas</span>
        <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($paidTotal, 0, ',', '.') }}</div>
        <span class="small text-secondary">Akumulasi denda yang telah dibayar</span>
      </div>
    </div>

    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm p-3 border-start border-primary border-4 h-100">
        <span class="text-secondary small text-uppercase fw-semibold">Total Akumulasi Denda</span>
        <div class="fs-4 fw-bold text-body mt-1">Rp {{ number_format($unpaidTotal + $paidTotal, 0, ',', '.') }}</div>
        <span class="small text-secondary">Keseluruhan denda final tercatat</span>
      </div>
    </div>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.denda.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kode transaksi, NIM, nama anggota, judul buku..." />
          </div>
        </div>

        <div class="col-12 col-sm-6 col-md-3">
          <select name="status" class="form-select">
            <option value="">Semua Status Pembayaran</option>
            <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Belum Lunas</option>
            <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Lunas</option>
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
          <select name="per_page" class="form-select" aria-label="Jumlah data per halaman">
            @foreach ([10, 25, 50] as $size)
              <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }} / hal</option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-funnel me-1"></i> Filter
          </button>
          @if (request()->hasAny(['search', 'status', 'per_page']))
            <a href="{{ route('admin.denda.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Tagihan Denda Keterlambatan</h2>
      <a href="{{ route('admin.pengaturan.edit') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
        <i class="bi bi-sliders"></i>
        <span>Atur Tarif Denda</span>
      </a>
    </div>

    <div class="card-body p-0">
      @if ($fines->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Kode Transaksi</th>
                <th scope="col">Anggota</th>
                <th scope="col">Buku</th>
                <th scope="col">Tgl Kembali</th>
                <th scope="col" class="text-end">Nominal Denda</th>
                <th scope="col">Status Pembayaran</th>
                <th scope="col" class="text-end" style="width: 180px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($fines as $index => $fine)
                @php
                  $item = $fine->loanItem;
                @endphp
                <tr>
                  <td class="text-center text-secondary small">{{ $fines->firstItem() + $index }}</td>
                  <td class="font-monospace fw-semibold small">{{ $item?->loan?->loan_code ?? '—' }}</td>
                  <td>
                    <div class="fw-bold text-body">{{ $item?->loan?->member?->user?->name ?? '—' }}</div>
                    <div class="text-secondary small font-monospace">NIM: {{ $item?->loan?->member?->student_number ?? '—' }}</div>
                  </td>
                  <td>
                    <div class="fw-medium text-truncate" style="max-width: 210px;" title="{{ $item?->book?->title ?? '' }}">
                      {{ $item?->book?->title ?? '—' }}
                    </div>
                    <div class="text-secondary small font-monospace">{{ $item?->book?->book_code ?? '' }}</div>
                  </td>
                  <td class="small">{{ $item?->returned_at ? $item->returned_at->format('d/m/Y H:i') : '—' }}</td>
                  <td class="text-end fw-bold {{ $fine->payment_status === 'unpaid' ? 'text-danger' : 'text-success' }}">
                    Rp {{ number_format($fine->final_amount, 0, ',', '.') }}
                  </td>
                  <td>
                    @if ($fine->payment_status === 'paid')
                      <span class="badge text-bg-success">Lunas</span>
                      @if ($fine->paid_at)
                        <div class="text-secondary small">{{ $fine->paid_at->format('d/m/Y H:i') }}</div>
                      @endif
                    @else
                      <span class="badge text-bg-danger">Belum Lunas</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      @if ($item)
                        <a href="{{ route('admin.peminjaman.show', $item->id) }}" class="btn btn-outline-secondary" title="Detail Transaksi">
                          <i class="bi bi-eye"></i>
                        </a>
                      @endif
                      @if ($fine->payment_status === 'unpaid')
                        <form action="{{ route('admin.denda.pay', $fine->id) }}" method="POST" class="d-inline">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn btn-success" title="Tandai Lunas">
                            <i class="bi bi-cash-coin me-1"></i> Lunasi
                          </button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="text-secondary small">
            Menampilkan {{ $fines->firstItem() ?? 0 }} - {{ $fines->lastItem() ?? 0 }} dari {{ $fines->total() }} tagihan denda
          </div>
          {{ $fines->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-cash-stack fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Data Denda</h3>
          <p class="small mb-0">Belum ada tagihan denda keterlambatan yang sesuai dengan filter.</p>
        </div>
      @endif
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Detail Transaksi Peminjaman')
@section('page_title', 'Rincian Transaksi: ' . $loanItem->loan->loan_code)
@section('page_subtitle', 'Informasi buku, tanggal jatuh tempo, status fisik, dan rekalkulasi denda')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.peminjaman.index') }}" class="text-decoration-none">Peminjaman</a></li>
  <li class="breadcrumb-item active" aria-current="page">Detail</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm text-center p-3 mb-4">
        <img src="{{ $loanItem->book->cover_url }}" alt="Sampul {{ $loanItem->book->title }}" class="rounded shadow-sm mx-auto mb-3" style="max-width: 160px; height: auto;" />
        <h2 class="fs-6 fw-bold mb-1">{{ $loanItem->book->title }}</h2>
        <p class="text-secondary small mb-2">{{ $loanItem->book->author_name }}</p>
        <div class="d-flex justify-content-center flex-wrap gap-1 mb-3">
          <span class="badge text-bg-light border text-secondary">{{ $loanItem->book->book_code }}</span>
          @if ($loanItem->bookCopy)
            <span class="badge text-bg-light border text-primary font-monospace">Eksemplar: {{ $loanItem->bookCopy->inventory_code }}</span>
          @endif
        </div>

        @if ($loanItem->status === 'borrowed')
          <div class="d-grid">
            <a href="{{ route('admin.pengembalian.create', $loanItem->id) }}" class="btn btn-success btn-sm">
              <i class="bi bi-box-arrow-in-left me-1"></i> Proses Pengembalian Buku
            </a>
          </div>
        @endif
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-6 fw-bold mb-0">Informasi Peminjam</h3>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Nama Anggota:</span>
              <span class="fw-bold">{{ $loanItem->loan->member->user->name ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">NIM:</span>
              <span class="font-monospace">{{ $loanItem->loan->member->student_number ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Program Studi:</span>
              <span>{{ $loanItem->loan->member->study_program ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Email:</span>
              <span>{{ $loanItem->loan->member->user->email ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">No. Telepon:</span>
              <span>{{ $loanItem->loan->member->phone_number ?? '—' }}</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-5 fw-bold mb-0">Status dan Tanggal Transaksi</h3>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12 col-sm-6">
              <div class="p-3 bg-body-tertiary rounded">
                <span class="text-secondary small d-block">Kode Transaksi:</span>
                <span class="fw-bold font-monospace fs-6">{{ $loanItem->loan->loan_code }}</span>
              </div>
            </div>
            <div class="col-12 col-sm-6">
              <div class="p-3 bg-body-tertiary rounded">
                <span class="text-secondary small d-block">Status Sirkulasi:</span>
                @if ($loanItem->status === 'returned')
                  <span class="badge text-bg-success fs-6">Dikembalikan</span>
                @elseif ($loanItem->is_overdue)
                  <span class="badge text-bg-danger fs-6">Terlambat ({{ $loanItem->days_late }} hari)</span>
                @else
                  <span class="badge text-bg-primary fs-6">Dipinjam (Aktif)</span>
                @endif
              </div>
            </div>

            <div class="col-12 col-sm-4">
              <div class="p-3 bg-body-tertiary rounded">
                <span class="text-secondary small d-block">Tanggal Pinjam:</span>
                <span class="fw-bold">{{ $loanItem->borrowed_at ? $loanItem->borrowed_at->format('d F Y') : '—' }}</span>
              </div>
            </div>

            <div class="col-12 col-sm-4">
              <div class="p-3 bg-body-tertiary rounded">
                <span class="text-secondary small d-block">Tanggal Jatuh Tempo:</span>
                <span class="fw-bold text-danger">{{ $loanItem->due_on ? $loanItem->due_on->format('d F Y') : '—' }}</span>
              </div>
            </div>

            <div class="col-12 col-sm-4">
              <div class="p-3 bg-body-tertiary rounded">
                <span class="text-secondary small d-block">Tanggal Kembali Aktual:</span>
                <span class="fw-bold text-success">{{ $loanItem->returned_at ? $loanItem->returned_at->format('d F Y H:i') : 'Belum Kembali' }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-5 fw-bold mb-0">Kalkulasi Denda Keterlambatan</h3>
        </div>
        <div class="card-body">
          <div class="row align-items-center g-3">
            <div class="col-12 col-md-6">
              <ul class="list-group list-group-flush small mb-0">
                <li class="list-group-item d-flex justify-content-between px-0">
                  <span class="text-secondary">Tarif Denda Harian:</span>
                  <span class="fw-semibold">Rp {{ number_format($loanItem->daily_fine_rate ?? 1000, 0, ',', '.') }} / hari</span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                  <span class="text-secondary">Jumlah Hari Terlambat:</span>
                  <span class="fw-semibold {{ $loanItem->days_late > 0 ? 'text-danger' : 'text-success' }}">{{ $loanItem->days_late }} hari</span>
                </li>
                <li class="list-group-item d-flex justify-content-between px-0">
                  <span class="text-secondary">Tipe Nominal Denda:</span>
                  <span>{{ $loanItem->status === 'returned' ? 'Denda Final (Tercatat Saat Kembali)' : 'Estimasi Denda Berjalan' }}</span>
                </li>
              </ul>
            </div>

            <div class="col-12 col-md-6 text-center text-md-end border-start">
              <span class="text-secondary small d-block mb-1">
                {{ $loanItem->status === 'returned' ? 'Total Denda Final:' : 'Estimasi Denda Terkini:' }}
              </span>
              <div class="display-6 fw-bold {{ $loanItem->calculated_fine > 0 ? 'text-danger' : 'text-success' }} mb-2">
                Rp {{ number_format($loanItem->calculated_fine, 0, ',', '.') }}
              </div>
              @if ($loanItem->status === 'returned' && $loanItem->fine && $loanItem->fine->final_amount > 0)
                @if ($loanItem->fine->payment_status === 'paid')
                  <span class="badge text-bg-success fs-6">
                    <i class="bi bi-check-circle me-1"></i> Lunas
                  </span>
                  @if ($loanItem->fine->paid_at)
                    <div class="text-secondary small mt-1">Dibayar pada {{ $loanItem->fine->paid_at->format('d/m/Y H:i') }}</div>
                  @endif
                @else
                  <div class="d-flex flex-column align-items-center align-items-md-end gap-2">
                    <span class="badge text-bg-warning text-dark">Belum Lunas</span>
                    <form action="{{ route('admin.denda.pay', $loanItem->fine->id) }}" method="POST" class="d-inline">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="btn btn-sm btn-success">
                        <i class="bi bi-cash-coin me-1"></i> Tandai Denda Lunas
                      </button>
                    </form>
                  </div>
                @endif
              @endif
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-start gap-2">
        <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Peminjaman
        </a>
      </div>
    </div>
  </div>
@endsection

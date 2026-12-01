@extends('layouts.admin')

@section('title', 'Konfirmasi Pengembalian Buku')
@section('page_title', 'Konfirmasi Pengembalian Buku')
@section('page_subtitle', 'Verifikasi penerimaan fisik buku dan pencatatan denda final secara permanen')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.pengembalian.index') }}" class="text-decoration-none">Pengembalian</a></li>
  <li class="breadcrumb-item active" aria-current="page">Konfirmasi</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm max-w-4xl mx-auto">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Formulir Konfirmasi Pengembalian Fisik</h2>
    </div>

    <div class="card-body">
      <div class="row g-4 mb-4">
        <div class="col-12 col-md-6 border-end">
          <h3 class="fs-6 fw-bold text-secondary text-uppercase mb-3">Informasi Buku & Transaksi</h3>
          <table class="table table-sm table-borderless small mb-0">
            <tr>
              <td class="text-secondary" style="width: 140px;">Kode Transaksi:</td>
              <td class="fw-bold font-monospace">{{ $loanItem->loan->loan_code }}</td>
            </tr>
            <tr>
              <td class="text-secondary">Judul Buku:</td>
              <td class="fw-bold">{{ $loanItem->book->title }}</td>
            </tr>
            <tr>
              <td class="text-secondary">Kode Buku:</td>
              <td><span class="badge text-bg-light border text-secondary">{{ $loanItem->book->book_code }}</span></td>
            </tr>
            <tr>
              <td class="text-secondary">Tanggal Pinjam:</td>
              <td>{{ $loanItem->borrowed_at ? $loanItem->borrowed_at->format('d F Y') : '—' }}</td>
            </tr>
            <tr>
              <td class="text-secondary">Tanggal Jatuh Tempo:</td>
              <td class="fw-bold text-danger">{{ $loanItem->due_on ? $loanItem->due_on->format('d F Y') : '—' }}</td>
            </tr>
          </table>
        </div>

        <div class="col-12 col-md-6">
          <h3 class="fs-6 fw-bold text-secondary text-uppercase mb-3">Informasi Anggota Peminjam</h3>
          <table class="table table-sm table-borderless small mb-0">
            <tr>
              <td class="text-secondary" style="width: 130px;">Nama Anggota:</td>
              <td class="fw-bold">{{ $loanItem->loan->member->user->name ?? '—' }}</td>
            </tr>
            <tr>
              <td class="text-secondary">NIM:</td>
              <td class="font-monospace">{{ $loanItem->loan->member->student_number ?? '—' }}</td>
            </tr>
            <tr>
              <td class="text-secondary">Program Studi:</td>
              <td>{{ $loanItem->loan->member->study_program ?? '—' }}</td>
            </tr>
            <tr>
              <td class="text-secondary">Email:</td>
              <td>{{ $loanItem->loan->member->user->email ?? '—' }}</td>
            </tr>
            <tr>
              <td class="text-secondary">No. Telepon:</td>
              <td>{{ $loanItem->loan->member->phone_number ?? '—' }}</td>
            </tr>
          </table>
        </div>
      </div>

      <div class="card bg-body-tertiary border-0 mb-4">
        <div class="card-body p-4 text-center">
          <h3 class="fs-6 fw-bold mb-2">Penetapan Denda Pengembalian</h3>
          @if ($daysLate > 0)
            <div class="alert alert-danger d-inline-block text-start mb-3">
              <i class="bi bi-exclamation-triangle-fill me-1"></i> Buku dikembalikan terlambat <strong>{{ $daysLate }} hari</strong> dari tanggal jatuh tempo ({{ $loanItem->due_on ? $loanItem->due_on->format('d/m/Y') : '' }}).
            </div>
            <div class="display-6 fw-bold text-danger mb-1">
              Rp {{ number_format($estimatedFine, 0, ',', '.') }}
            </div>
            <p class="text-secondary small mb-0">
              Perhitungan: {{ $daysLate }} hari &times; Rp {{ number_format($loanItem->daily_fine_rate ?? 1000, 0, ',', '.') }}/hari. Nominal denda ini akan disimpan sebagai denda final transaksi.
            </p>
          @else
            <div class="alert alert-success d-inline-block text-start mb-3">
              <i class="bi bi-check-circle-fill me-1"></i> Buku dikembalikan tepat waktu pada atau sebelum tanggal jatuh tempo.
            </div>
            <div class="display-6 fw-bold text-success mb-1">
              Rp 0
            </div>
            <p class="text-secondary small mb-0">
              Tidak ada denda keterlambatan yang dibebankan pada transaksi ini.
            </p>
          @endif
        </div>
      </div>

      <div class="alert alert-info small mb-4">
        <i class="bi bi-shield-check me-1"></i> Konfirmasi pengembalian akan:
        <ul class="mb-0 ps-3 mt-1">
          <li>Mencatat tanggal dan waktu pengembalian aktual ({{ app(\App\Services\LendingService::class)->getNow()->format('d/m/Y H:i') }}).</li>
          <li>Mengubah status peminjaman menjadi <strong>Dikembalikan</strong>.</li>
          <li>Mengembalikan stok tersedia buku <strong>{{ $loanItem->book->title }}</strong> sebesar +1 eksemplar.</li>
          <li>Mengunci denda final transaksi secara permanen agar tidak berubah di masa mendatang.</li>
        </ul>
      </div>

      <form method="POST" action="{{ route('admin.pengembalian.store', $loanItem->id) }}">
        @csrf
        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-success px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Konfirmasi Penerimaan Buku & Selesaikan Transaksi
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection

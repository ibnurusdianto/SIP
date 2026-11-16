@extends('layouts.admin')

@section('title', 'Buat Peminjaman Buku')
@section('page_title', 'Buat Peminjaman Buku')
@section('page_subtitle', 'Catat transaksi peminjaman buku untuk anggota mahasiswa perpustakaan')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.peminjaman.index') }}" class="text-decoration-none">Peminjaman</a></li>
  <li class="breadcrumb-item active" aria-current="page">Buat</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm max-w-4xl">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Formulir Peminjaman Buku oleh Petugas</h2>
    </div>

    <div class="card-body">
      <form method="POST" action="{{ route('admin.peminjaman.store') }}">
        @csrf

        <div class="mb-3">
          <label for="member_id" class="form-label fw-semibold">Pilih Anggota Peminjam <span class="text-danger">*</span></label>
          <select id="member_id" name="member_id" class="form-select @error('member_id') is-invalid @enderror" required>
            <option value="">-- Pilih Mahasiswa / Anggota Aktif --</option>
            @foreach ($members as $m)
              <option value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'selected' : '' }}>
                {{ $m->user->name }} (NIM: {{ $m->student_number }} - {{ $m->study_program ?? 'Umum' }}) [Pinjaman Aktif: {{ $m->active_loans_count }}/{{ $settings->max_active_loans ?? 3 }}]
              </option>
            @endforeach
          </select>
          @error('member_id')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="mb-3">
          <label for="book_id" class="form-label fw-semibold">Pilih Buku yang Dipinjam <span class="text-danger">*</span></label>
          <select id="book_id" name="book_id" class="form-select @error('book_id') is-invalid @enderror" required>
            <option value="">-- Pilih Buku (Hanya yang memiliki stok tersedia) --</option>
            @foreach ($books as $b)
              <option value="{{ $b->id }}" {{ old('book_id') == $b->id ? 'selected' : '' }}>
                {{ $b->title }} [Kode: {{ $b->book_code }}] - Tersedia: {{ $b->available_stock }} eksemplar
              </option>
            @endforeach
          </select>
          @error('book_id')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="mb-3">
          <label for="notes" class="form-label fw-semibold">Catatan Transaksi <span class="text-secondary small">(Opsional)</span></label>
          <textarea id="notes" name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror" placeholder="Catatan kondisi buku saat dipinjam...">{{ old('notes') }}</textarea>
          @error('notes')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="alert alert-light border small mb-4">
          <div class="fw-semibold mb-1"><i class="bi bi-info-circle text-primary me-1"></i> Ketentuan Peminjaman Sistem:</div>
          <ul class="mb-0 ps-3">
            <li>Durasi masa pinjam: <strong>{{ $settings->loan_duration_days ?? 7 }} hari kalender</strong> sejak hari transaksi dibuat.</li>
            <li>Batas maksimum pinjaman aktif per anggota: <strong>{{ $settings->max_active_loans ?? 3 }} buku</strong>.</li>
            <li>Tarif denda keterlambatan: <strong>Rp {{ number_format($settings->daily_fine_rate ?? 1000, 0, ',', '.') }} / hari keterlambatan</strong>.</li>
            <li>Stok buku akan berkurang tepat 1 eksemplar secara otomatis saat peminjaman dicatat.</li>
          </ul>
        </div>

        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-warning text-dark px-4 fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Konfirmasi Peminjaman
          </button>
        </div>
      </form>
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Pengaturan Peminjaman')
@section('page_title', 'Pengaturan Peminjaman & Denda')
@section('page_subtitle', 'Konfigurasi parameter global durasi pinjam, kuota aktif anggota, tarif denda harian, dan zona waktu')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Pengaturan Peminjaman</li>
@endsection

@section('content')
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Parameter Operasional Sirkulasi</h2>
        </div>

        <div class="card-body p-4">
          <form method="POST" action="{{ route('admin.pengaturan.update') }}">
            @csrf
            @method('PUT')

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-6">
                <label for="loan_duration_days" class="form-label fw-semibold">Durasi Peminjaman (Hari) <span class="text-danger">*</span></label>
                <input type="number" id="loan_duration_days" name="loan_duration_days" value="{{ old('loan_duration_days', $settings->loan_duration_days) }}" class="form-control @error('loan_duration_days') is-invalid @enderror" min="1" max="365" required />
                <div class="form-text small">Jumlah hari kalender sebelum transaksi berstatus jatuh tempo.</div>
                @error('loan_duration_days')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-md-6">
                <label for="max_active_loans" class="form-label fw-semibold">Batas Maksimum Pinjaman Aktif <span class="text-danger">*</span></label>
                <input type="number" id="max_active_loans" name="max_active_loans" value="{{ old('max_active_loans', $settings->max_active_loans) }}" class="form-control @error('max_active_loans') is-invalid @enderror" min="1" max="50" required />
                <div class="form-text small">Maksimal buku yang boleh dipinjam bersamaan oleh satu anggota.</div>
                @error('max_active_loans')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="row g-3 mb-4">
              <div class="col-12 col-md-6">
                <label for="daily_fine_rate" class="form-label fw-semibold">Tarif Denda Harian (Rp) <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text bg-body-tertiary">Rp</span>
                  <input type="number" id="daily_fine_rate" name="daily_fine_rate" value="{{ old('daily_fine_rate', (int) $settings->daily_fine_rate) }}" class="form-control @error('daily_fine_rate') is-invalid @enderror" min="0" max="1000000" required />
                  @error('daily_fine_rate')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
                <div class="form-text small">Berlaku untuk transaksi peminjaman baru. Transaksi lama tetap memakai snapshot tarif saat dipinjam.</div>
              </div>

              <div class="col-12 col-md-6">
                <label for="timezone" class="form-label fw-semibold">Zona Waktu Perpustakaan <span class="text-danger">*</span></label>
                <select id="timezone" name="timezone" class="form-select @error('timezone') is-invalid @enderror" required>
                  @foreach ($timezones as $tzKey => $tzLabel)
                    <option value="{{ $tzKey }}" {{ old('timezone', $settings->timezone) === $tzKey ? 'selected' : '' }}>
                      {{ $tzLabel }}
                    </option>
                  @endforeach
                </select>
                <div class="form-text small">Menentukan acuan tanggal jatuh tempo dan perhitungan hari keterlambatan.</div>
                @error('timezone')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>

            <div class="alert alert-info small mb-4">
              <i class="bi bi-info-circle me-1"></i> Perubahan pengaturan langsung diterapkan pada transaksi baru, validasi kuota anggota, dan penjadwalan pemeriksaan keterlambatan tanpa memengaruhi snapshot tarif transaksi yang sudah berjalan.
            </div>

            <div class="d-flex justify-content-between align-items-center border-top pt-3">
              <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
              </a>
              <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-save me-1"></i> Simpan Pengaturan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

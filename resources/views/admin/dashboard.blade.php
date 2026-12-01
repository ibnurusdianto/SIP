@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page_title', 'Dashboard Admin')
@section('page_subtitle', 'Ringkasan data perpustakaan dan pemantauan transaksi peminjaman buku')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
  <div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
      <div class="small-box text-bg-primary shadow-sm h-100">
        <div class="inner">
          <h3>{{ $totalJudulBuku }}</h3>
          <p class="mb-1 fw-bold">Judul Buku Aktif</p>
          <span class="small d-block opacity-75">
            {{ $totalEksemplar }} total eksemplar
          </span>
        </div>
        <i class="bi bi-journal-bookmark small-box-icon" aria-hidden="true"></i>
        <a href="{{ route('admin.buku.index') }}" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover d-flex justify-content-between align-items-center">
          <span>Kelola Buku</span>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <div class="small-box text-bg-info shadow-sm h-100">
        <div class="inner">
          <h3>{{ $eksemplarTersedia }}</h3>
          <p class="mb-1 fw-bold">Eksemplar Tersedia</p>
          <span class="small d-block opacity-75">
            Dapat dipinjam saat ini
          </span>
        </div>
        <i class="bi bi-check2-circle small-box-icon" aria-hidden="true"></i>
        <a href="{{ route('admin.buku.index', ['availability' => 'available']) }}" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover d-flex justify-content-between align-items-center">
          <span>Lihat Stok Tersedia</span>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <div class="small-box text-bg-success shadow-sm h-100">
        <div class="inner">
          <h3>{{ $anggotaAktif ?? $totalAnggota }}</h3>
          <p class="mb-1 fw-bold">Anggota Aktif</p>
          <span class="small d-block opacity-75">
            {{ $anggotaNonaktif ?? 0 }} nonaktif &bull; {{ $anggotaArsip ?? 0 }} diarsipkan
          </span>
        </div>
        <i class="bi bi-people small-box-icon" aria-hidden="true"></i>
        <a href="{{ route('admin.anggota.index') }}" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover d-flex justify-content-between align-items-center">
          <span>Kelola Anggota</span>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <div class="small-box text-bg-warning shadow-sm h-100">
        <div class="inner">
          <h3>{{ $peminjamanAktif }}</h3>
          <p class="mb-1 fw-bold">Peminjaman Aktif</p>
          <span class="small d-block opacity-75">
            {{ $transaksiSelesai }} transaksi selesai
          </span>
        </div>
        <i class="bi bi-arrow-left-right small-box-icon" aria-hidden="true"></i>
        <a href="{{ route('admin.peminjaman.index') }}" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover d-flex justify-content-between align-items-center">
          <span>Semua Peminjaman</span>
          <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm h-100 {{ $peminjamanTerlambat > 0 ? 'border-start border-danger border-4' : 'border-start border-success border-4' }}">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="text-secondary fw-semibold small text-uppercase">Peminjaman Terlambat</span>
            <i class="bi {{ $peminjamanTerlambat > 0 ? 'bi-exclamation-octagon text-danger' : 'bi-shield-check text-success' }} fs-4"></i>
          </div>
          <div class="display-6 fw-bold {{ $peminjamanTerlambat > 0 ? 'text-danger' : 'text-success' }} mb-1">
            {{ $peminjamanTerlambat }}
          </div>
          <p class="text-secondary small mb-3">
            @if ($peminjamanTerlambat > 0)
              Transaksi aktif telah melewati tanggal jatuh tempo dan memerlukan tindak lanjut pengembalian/denda.
            @else
              Semua transaksi peminjaman aktif masih dalam batas waktu pengembalian yang tertib.
            @endif
          </p>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-sm {{ $peminjamanTerlambat > 0 ? 'btn-danger' : 'btn-outline-secondary' }}">
              <i class="bi bi-box-arrow-in-left me-1"></i> Proses Pengembalian
            </a>
            @if ($peminjamanTerlambat > 0)
              <form action="{{ route('admin.peminjaman.reminders') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">
                  <i class="bi bi-bell me-1"></i> Kirim Pengingat
                </button>
              </form>
            @endif
          </div>
          @if (($dendaBelumLunasCount ?? 0) > 0)
            <div class="mt-3 pt-2 border-top small d-flex justify-content-between align-items-center">
              <span class="text-secondary">Denda belum lunas ({{ $dendaBelumLunasCount }}):</span>
              <a href="{{ route('admin.denda.index', ['status' => 'unpaid']) }}" class="fw-bold text-danger text-decoration-none">
                Rp {{ number_format($totalDendaBelumLunas ?? 0, 0, ',', '.') }} &rarr;
              </a>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-12 col-md-8">
      <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Akses Cepat Pengelolaan</h2>
        </div>
        <div class="card-body d-flex flex-wrap align-items-center gap-2">
          <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
            <span>Data Buku</span>
          </a>
          <a href="{{ route('admin.buku.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-circle" aria-hidden="true"></i>
            <span>Tambah Buku</span>
          </a>
          <a href="{{ route('admin.anggota.index') }}" class="btn btn-outline-success d-inline-flex align-items-center gap-2">
            <i class="bi bi-people" aria-hidden="true"></i>
            <span>Data Anggota</span>
          </a>
          <a href="{{ route('admin.peminjaman.create') }}" class="btn btn-warning text-dark d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-circle" aria-hidden="true"></i>
            <span>Pinjamkan Buku</span>
          </a>
          <a href="{{ route('admin.pengembalian.index') }}" class="btn btn-outline-danger d-inline-flex align-items-center gap-2">
            <i class="bi bi-box-arrow-in-left" aria-hidden="true"></i>
            <span>Pengembalian Buku</span>
          </a>
          <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
            <i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i>
            <span>Laporan Peminjaman</span>
          </a>
          <a href="{{ route('admin.denda.index') }}" class="btn btn-outline-info d-inline-flex align-items-center gap-2">
            <i class="bi bi-cash-coin" aria-hidden="true"></i>
            <span>Denda &amp; Pembayaran</span>
          </a>
          <a href="{{ route('admin.pengaturan.edit') }}" class="btn btn-outline-dark d-inline-flex align-items-center gap-2">
            <i class="bi bi-sliders" aria-hidden="true"></i>
            <span>Pengaturan</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-12 col-xl-8">
      <div class="card border-0 shadow-sm mb-4 sip-recent-loans-card">
        <div class="card-header bg-transparent sip-recent-loans-header d-flex flex-column flex-sm-row align-items-start align-items-sm-center justify-content-between gap-2 p-3">
          <div class="sip-recent-loans-title-group d-flex flex-column">
            <h2 class="card-title sip-recent-loans-title fs-5 fw-bold mb-1">Transaksi Peminjaman Terbaru</h2>
            <p class="sip-recent-loans-subtitle text-secondary small mb-0">Pemantauan 10 transaksi peminjaman buku terakhir</p>
          </div>
          <a href="{{ route('admin.peminjaman.index') }}" class="btn btn-sm btn-outline-primary sip-btn-view-all d-inline-flex align-items-center gap-1 flex-shrink-0 align-self-start align-self-sm-center">
            <span>Lihat Semua</span>
            <i class="bi bi-arrow-right" aria-hidden="true"></i>
          </a>
        </div>
        <div class="card-body p-0">
          @if ($daftarPeminjaman->isNotEmpty())
            <div class="table-responsive d-none d-md-block">
              <table class="table table-hover align-middle mb-0 sip-loan-table">
                <thead class="table-light">
                  <tr>
                    <th scope="col" class="text-center" style="width: 44px;">#</th>
                    <th scope="col" style="min-width: 170px;">Kode / Peminjam</th>
                    <th scope="col" style="min-width: 200px;">Buku</th>
                    <th scope="col" class="text-nowrap" style="width: 110px;">Tgl Pinjam</th>
                    <th scope="col" class="text-nowrap" style="width: 110px;">Jatuh Tempo</th>
                    <th scope="col" class="text-nowrap" style="width: 140px;">Status</th>
                    <th scope="col" class="text-nowrap" style="width: 110px;">Denda</th>
                    <th scope="col" class="text-end text-nowrap" style="width: 140px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($daftarPeminjaman as $index => $item)
                    <tr>
                      <td class="text-center text-secondary small fw-medium">{{ $index + 1 }}</td>
                      <td>
                        <div class="sip-loan-code-badge mb-1">{{ $item->loan?->loan_code ?? '—' }}</div>
                        <div class="fw-semibold text-body text-break">{{ $item->loan?->member?->user?->name ?? 'Anggota Tidak Ditemukan' }}</div>
                        @if ($item->loan?->member?->student_number)
                          <div class="text-secondary small font-monospace">NIM: {{ $item->loan->member->student_number }}</div>
                        @endif
                        @if ($item->loan?->member?->trashed())
                          <span class="badge text-bg-secondary" style="font-size: 0.7rem;">Diarsipkan</span>
                        @endif
                      </td>
                      <td>
                        <div class="fw-medium text-body text-break">{{ $item->book?->title ?? 'Buku Tidak Ditemukan' }}</div>
                        @if ($item->book?->book_code)
                          <div class="sip-book-code-badge mt-0.5">{{ $item->book->book_code }}</div>
                        @endif
                        @if ($item->book?->trashed())
                          <span class="badge text-bg-secondary" style="font-size: 0.7rem;">Diarsipkan</span>
                        @endif
                      </td>
                      <td class="small text-secondary text-nowrap">
                        {{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}
                      </td>
                      <td class="small text-secondary text-nowrap">
                        {{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}
                      </td>
                      <td class="text-nowrap">
                        @if ($item->status === 'returned')
                          <span class="badge text-bg-success sip-status-badge">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i> Dikembalikan
                          </span>
                        @elseif ($item->is_overdue)
                          <span class="badge text-bg-danger sip-status-badge">
                            <i class="bi bi-clock-history" aria-hidden="true"></i> Terlambat {{ $item->days_late }} hari
                          </span>
                        @else
                          <span class="badge text-bg-primary sip-status-badge">
                            <i class="bi bi-journal-bookmark" aria-hidden="true"></i> Dipinjam
                          </span>
                        @endif
                      </td>
                      <td class="text-nowrap">
                        @php
                          $denda = $item->calculated_fine;
                        @endphp
                        @if ($denda > 0)
                          <span class="text-danger fw-bold">Rp {{ number_format($denda, 0, ',', '.') }}</span>
                        @else
                          <span class="text-secondary small">Rp 0</span>
                        @endif
                      </td>
                      <td class="text-end text-nowrap">
                        <div class="btn-group btn-group-sm">
                          @if ($item->status === 'borrowed')
                            <a href="{{ route('admin.pengembalian.create', $item->id) }}" class="btn btn-outline-success" title="Kembalikan buku" aria-label="Kembalikan buku {{ $item->book?->title ?? '' }}">
                              <i class="bi bi-box-arrow-in-left me-1" aria-hidden="true"></i>Kembalikan
                            </a>
                          @endif
                          <a href="{{ route('admin.peminjaman.show', $item->id) }}" class="btn btn-outline-secondary" title="Detail peminjaman" aria-label="Detail peminjaman {{ $item->loan?->loan_code ?? '' }}">
                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
                          </a>
                        </div>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <div class="d-block d-md-none list-group list-group-flush">
              @foreach ($daftarPeminjaman as $index => $item)
                <div class="list-group-item sip-loan-card-item">
                  <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="sip-loan-code-badge">{{ $item->loan?->loan_code ?? '—' }}</span>
                    @if ($item->status === 'returned')
                      <span class="badge text-bg-success sip-status-badge">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i> Dikembalikan
                      </span>
                    @elseif ($item->is_overdue)
                      <span class="badge text-bg-danger sip-status-badge">
                        <i class="bi bi-clock-history" aria-hidden="true"></i> Terlambat {{ $item->days_late }} hari
                      </span>
                    @else
                      <span class="badge text-bg-primary sip-status-badge">
                        <i class="bi bi-journal-bookmark" aria-hidden="true"></i> Dipinjam
                      </span>
                    @endif
                  </div>

                  <div class="mb-2">
                    <span class="text-secondary small d-block mb-0.5">Peminjam:</span>
                    <div class="fw-bold text-body text-break">{{ $item->loan?->member?->user?->name ?? 'Anggota Tidak Ditemukan' }}</div>
                    @if ($item->loan?->member?->student_number)
                      <div class="text-secondary small font-monospace">NIM: {{ $item->loan->member->student_number }}</div>
                    @endif
                    @if ($item->loan?->member?->trashed())
                      <span class="badge text-bg-secondary" style="font-size: 0.7rem;">Diarsipkan</span>
                    @endif
                  </div>

                  <div class="sip-book-info-box mb-2.5">
                    <span class="text-secondary small d-block mb-0.5">Buku:</span>
                    <div class="fw-medium text-body text-break">
                      <i class="bi bi-book me-1 text-primary" aria-hidden="true"></i>{{ $item->book?->title ?? 'Buku Tidak Ditemukan' }}
                    </div>
                    @if ($item->book?->book_code)
                      <div class="sip-book-code-badge mt-0.5 ps-3">{{ $item->book->book_code }}</div>
                    @endif
                    @if ($item->book?->trashed())
                      <div class="mt-1 ps-3"><span class="badge text-bg-secondary" style="font-size: 0.7rem;">Diarsipkan</span></div>
                    @endif
                  </div>

                  <div class="row g-2 small text-secondary mb-3">
                    <div class="col-6">
                      <div>Tgl Pinjam:</div>
                      <div class="fw-semibold text-body">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</div>
                    </div>
                    <div class="col-6">
                      <div>Jatuh Tempo:</div>
                      <div class="fw-semibold text-body">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</div>
                    </div>
                    @php
                      $denda = $item->calculated_fine;
                    @endphp
                    @if ($denda > 0)
                      <div class="col-12 pt-1 border-top border-secondary-subtle">
                        <div class="d-flex justify-content-between align-items-center">
                          <span class="text-danger fw-semibold">Denda:</span>
                          <span class="text-danger fw-bold">Rp {{ number_format($denda, 0, ',', '.') }}</span>
                        </div>
                      </div>
                    @endif
                  </div>

                  <div class="d-flex gap-2">
                    <a href="{{ route('admin.peminjaman.show', $item->id) }}" class="btn btn-sm btn-outline-secondary flex-fill text-center d-inline-flex align-items-center justify-content-center gap-1" aria-label="Detail peminjaman {{ $item->loan?->loan_code ?? '' }}">
                      <i class="bi bi-eye" aria-hidden="true"></i>Detail
                    </a>
                    @if ($item->status === 'borrowed')
                      <a href="{{ route('admin.pengembalian.create', $item->id) }}" class="btn btn-sm btn-outline-success flex-fill text-center d-inline-flex align-items-center justify-content-center gap-1" aria-label="Kembalikan buku {{ $item->book?->title ?? '' }}">
                        <i class="bi bi-box-arrow-in-left" aria-hidden="true"></i>Kembalikan
                      </a>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <div class="py-5 px-3 text-center text-secondary">
              <i class="bi bi-inbox fs-1 mb-2 d-block opacity-50" aria-hidden="true"></i>
              <p class="mb-0 fw-semibold text-body">Belum ada transaksi peminjaman untuk ditampilkan.</p>
              <span class="visually-hidden">Belum ada transaksi peminjaman.</span>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Daftar Peminjaman Terlambat</h2>
          <span class="badge text-bg-danger">{{ $peminjamanTerlambat }}</span>
        </div>
        <div class="card-body p-0">
          @if ($daftarTerlambat->isNotEmpty())
            <ul class="list-group list-group-flush">
              @foreach ($daftarTerlambat as $overdue)
                <li class="list-group-item p-3">
                  <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fw-semibold text-body">{{ $overdue->loan?->member?->user?->name ?? '—' }}</span>
                    <span class="badge text-bg-danger">Terlambat {{ $overdue->days_late }} hari</span>
                  </div>
                  <div class="text-secondary small mb-2 text-truncate" title="{{ $overdue->book?->title ?? '' }}">
                    {{ $overdue->book?->title ?? '—' }}
                  </div>
                  <div class="d-flex justify-content-between align-items-center small">
                    <span class="text-danger fw-bold">
                      Denda: Rp {{ number_format($overdue->calculated_fine, 0, ',', '.') }}
                    </span>
                    <a href="{{ route('admin.pengembalian.create', $overdue->id) }}" class="btn btn-xs btn-outline-success">
                      Kembalikan
                    </a>
                  </div>
                </li>
              @endforeach
            </ul>
          @else
            <div class="py-5 text-center text-secondary">
              <i class="bi bi-check-circle fs-1 text-success mb-2 d-block"></i>
              <p class="mb-0 small">Tidak ada peminjaman terlambat saat ini.</p>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection

@extends('layouts.admin')

@section('title', 'Detail Buku')
@section('page_title', 'Detail Buku: ' . $book->title)
@section('page_subtitle', 'Informasi katalog, nomor inventaris eksemplar, dan riwayat peminjaman')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.buku.index') }}" class="text-decoration-none">Buku</a></li>
  <li class="breadcrumb-item active" aria-current="page">Detail</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12 col-md-4">
      <div class="card border-0 shadow-sm text-center p-3 mb-4">
        <img src="{{ $book->cover_url }}" alt="Sampul {{ $book->title }}" class="rounded shadow-sm mx-auto mb-3" style="max-width: 200px; height: auto; object-fit: cover;" />
        <h2 class="fs-5 fw-bold mb-1">{{ $book->title }}</h2>
        <p class="text-secondary small mb-2">{{ $book->author_name }}</p>
        <div class="d-flex justify-content-center gap-2 mb-3">
          @if ($book->is_active)
            <span class="badge text-bg-success">Aktif</span>
          @else
            <span class="badge text-bg-secondary">Nonaktif</span>
          @endif
          @if ($book->available_stock > 0)
            <span class="badge text-bg-primary">Tersedia: {{ $book->available_stock }}</span>
          @else
            <span class="badge text-bg-danger">Stok Habis</span>
          @endif
        </div>

        <div class="d-grid gap-2">
          <a href="{{ route('admin.buku.edit', $book->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Ubah Data Buku
          </a>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-6 fw-bold mb-0">Metadata Buku</h3>
        </div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Kode Buku:</span>
              <span class="fw-semibold font-monospace">{{ $book->book_code }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">ISBN:</span>
              <span>{{ $book->isbn ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Kategori:</span>
              <span class="badge text-bg-light border text-secondary">{{ $book->category->name ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Penerbit:</span>
              <span>{{ $book->publisher ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Tahun Terbit:</span>
              <span>{{ $book->publication_year ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Lokasi Rak:</span>
              <span class="badge text-bg-info text-dark">{{ $book->shelf_location ?? '—' }}</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Total Stok:</span>
              <span class="fw-bold">{{ $book->total_stock }} eksemplar</span>
            </li>
            <li class="list-group-item d-flex justify-content-between py-2">
              <span class="text-secondary">Sedang Dipinjam:</span>
              <span class="fw-bold text-warning">{{ $book->active_loans_count }} eksemplar</span>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-8">
      <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-5 fw-bold mb-0">Sinopsis / Deskripsi</h3>
        </div>
        <div class="card-body">
          @if ($book->description)
            <p class="text-body mb-0" style="white-space: pre-line;">{{ $book->description }}</p>
          @else
            <p class="text-secondary fst-italic mb-0">Tidak ada deskripsi atau sinopsis yang dimasukkan untuk buku ini.</p>
          @endif
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h3 class="card-title fs-5 fw-bold mb-0">Riwayat Transaksi Peminjaman Buku Ini</h3>
        </div>
        <div class="card-body p-0">
          @if ($loanItems->isNotEmpty())
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th scope="col" class="text-center" style="width: 50px;">#</th>
                    <th scope="col">Kode Transaksi</th>
                    <th scope="col">Peminjam</th>
                    <th scope="col">Tgl Pinjam</th>
                    <th scope="col">Jatuh Tempo</th>
                    <th scope="col">Status</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($loanItems as $index => $item)
                    <tr>
                      <td class="text-center text-secondary small">{{ $loanItems->firstItem() + $index }}</td>
                      <td class="font-monospace small">{{ $item->loan->loan_code }}</td>
                      <td>
                        <div class="fw-semibold">{{ $item->loan->member->user->name ?? '—' }}</div>
                        <div class="text-secondary small">NIM: {{ $item->loan->member->student_number ?? '—' }}</div>
                      </td>
                      <td class="small">{{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}</td>
                      <td class="small">{{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}</td>
                      <td>
                        @if ($item->status === 'returned')
                          <span class="badge text-bg-success">Dikembalikan</span>
                        @elseif ($item->is_overdue)
                          <span class="badge text-bg-danger">Terlambat</span>
                        @else
                          <span class="badge text-bg-primary">Dipinjam</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="text-secondary small">
                Menampilkan {{ $loanItems->firstItem() ?? 0 }} - {{ $loanItems->lastItem() ?? 0 }} dari {{ $loanItems->total() }} riwayat peminjaman
              </div>
              {{ $loanItems->links('pagination::bootstrap-5') }}
            </div>
          @else
            <div class="py-4 text-center text-secondary">
              <i class="bi bi-clock-history fs-2 mb-1 d-block"></i>
              <p class="mb-0 small">Belum ada riwayat peminjaman untuk buku ini.</p>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection

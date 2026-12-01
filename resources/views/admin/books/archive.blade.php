@extends('layouts.admin')

@section('title', 'Arsip Buku')
@section('page_title', 'Arsip Koleksi Buku')
@section('page_subtitle', 'Daftar buku yang telah diarsipkan untuk menjaga integritas riwayat transaksi peminjaman')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.buku.index') }}" class="text-decoration-none">Buku</a></li>
  <li class="breadcrumb-item active" aria-current="page">Arsip</li>
@endsection

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a class="nav-link" href="{{ route('admin.buku.index') }}">
          <i class="bi bi-journal-bookmark me-1"></i> Katalog Utama
          @if (isset($activeCount) && $activeCount > 0)
            <span class="badge text-bg-light border text-secondary ms-1">{{ $activeCount }}</span>
          @endif
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="{{ route('admin.buku.archive-index') }}">
          <i class="bi bi-archive me-1"></i> Arsip Buku
          <span class="badge text-bg-secondary ms-1">{{ $books->total() }}</span>
        </a>
      </li>
    </ul>

    <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1">
      <i class="bi bi-arrow-left"></i>
      <span>Kembali ke Katalog</span>
    </a>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.buku.archive-index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-7">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari judul, kode buku, ISBN, atau penulis dalam arsip..." />
          </div>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
          <select name="per_page" class="form-select" aria-label="Jumlah data per halaman">
            @foreach ([10, 25, 50] as $size)
              <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }} / hal</option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-search me-1"></i> Cari Arsip
          </button>
          @if (request()->hasAny(['search', 'per_page']))
            <a href="{{ route('admin.buku.archive-index') }}" class="btn btn-outline-secondary" title="Reset Pencarian">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Buku dalam Arsip</h2>
    </div>

    <div class="card-body p-0">
      @if ($books->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" class="text-center" style="width: 50px;">#</th>
                <th scope="col">Kode & Judul</th>
                <th scope="col">Penulis</th>
                <th scope="col">Kategori</th>
                <th scope="col" class="text-center">Total Stok</th>
                <th scope="col">Tanggal Diarsipkan</th>
                <th scope="col" class="text-end" style="width: 140px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($books as $index => $book)
                <tr>
                  <td class="text-center text-secondary small">{{ $books->firstItem() + $index }}</td>
                  <td>
                    <div class="fw-bold text-body">{{ $book->title }}</div>
                    <div class="text-secondary small font-monospace">{{ $book->book_code }}</div>
                  </td>
                  <td>{{ $book->author_name }}</td>
                  <td>
                    @if ($book->category)
                      <span class="badge text-bg-light border text-secondary">{{ $book->category->name }}</span>
                    @else
                      <span class="text-secondary small">—</span>
                    @endif
                  </td>
                  <td class="text-center fw-bold">{{ $book->total_stock }}</td>
                  <td class="small text-secondary">
                    {{ $book->deleted_at ? $book->deleted_at->format('d/m/Y H:i') : '—' }}
                  </td>
                  <td class="text-end">
                    <form action="{{ route('admin.buku.restore', $book->id) }}" method="POST" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Pulihkan
                      </button>
                    </form>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="text-secondary small">
            Menampilkan {{ $books->firstItem() ?? 0 }} - {{ $books->lastItem() ?? 0 }} dari {{ $books->total() }} buku dalam arsip
          </div>
          {{ $books->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-archive fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Buku dalam Arsip</h3>
          <p class="small mb-3">Belum ada buku yang diarsipkan atau tidak sesuai dengan pencarian Anda.</p>
          <a href="{{ route('admin.buku.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-left me-1"></i> Lihat Katalog Utama
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

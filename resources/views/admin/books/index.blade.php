@extends('layouts.admin')

@section('title', 'Kelola Data Buku')
@section('page_title', 'Kelola Data Buku')
@section('page_subtitle', 'Katalog koleksi buku, ketersediaan eksemplar, dan pencarian inventaris')

@section('breadcrumbs')
  <li class="breadcrumb-item active" aria-current="page">Buku</li>
@endsection

@section('content')
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a class="nav-link active" aria-current="page" href="{{ route('admin.buku.index') }}">
          <i class="bi bi-journal-bookmark me-1"></i> Katalog Utama
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" href="{{ route('admin.buku.archive-index') }}">
          <i class="bi bi-archive me-1"></i> Arsip Buku
          @if (isset($archivedCount) && $archivedCount > 0)
            <span class="badge text-bg-secondary ms-1">{{ $archivedCount }}</span>
          @endif
        </a>
      </li>
    </ul>

    <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
      <i class="bi bi-tags"></i>
      <span>Kelola Kategori</span>
    </a>
  </div>

  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.buku.index') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
          <div class="input-group">
            <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari judul, kode, ISBN, penulis..." />
          </div>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
          <select name="category_id" class="form-select">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
              <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                {{ $cat->name }}
              </option>
            @endforeach
          </select>
        </div>

        <div class="col-12 col-sm-6 col-md-2">
          <select name="availability" class="form-select">
            <option value="">Semua Stok</option>
            <option value="available" {{ request('availability') === 'available' ? 'selected' : '' }}>Tersedia</option>
            <option value="unavailable" {{ request('availability') === 'unavailable' ? 'selected' : '' }}>Habis</option>
          </select>
        </div>

        <div class="col-6 col-sm-6 col-md-2">
          <select name="sort" class="form-select" aria-label="Urutkan buku">
            <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
            <option value="title_asc" {{ request('sort') === 'title_asc' ? 'selected' : '' }}>Judul A–Z</option>
            <option value="stock_desc" {{ request('sort') === 'stock_desc' ? 'selected' : '' }}>Stok Terbanyak</option>
          </select>
        </div>

        <div class="col-6 col-sm-6 col-md-2 d-flex gap-2">
          <select name="per_page" class="form-select" aria-label="Jumlah data per halaman" style="max-width: 82px;">
            @foreach ([10, 25, 50] as $size)
              <option value="{{ $size }}" {{ (int) request('per_page', 10) === $size ? 'selected' : '' }}>{{ $size }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-primary flex-grow-1">
            <i class="bi bi-funnel"></i>
          </button>
          @if (request()->hasAny(['search', 'category_id', 'availability', 'sort', 'per_page']))
            <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
              <i class="bi bi-arrow-counterclockwise"></i>
            </a>
          @endif
        </div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Daftar Koleksi Buku</h2>
      <a href="{{ route('admin.buku.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-1">
        <i class="bi bi-plus-circle"></i>
        <span>Tambah Buku</span>
      </a>
    </div>

    <div class="card-body p-0">
      @if ($books->isNotEmpty())
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th scope="col" style="width: 70px;">Sampul</th>
                <th scope="col">Kode & Judul</th>
                <th scope="col">Penulis & Penerbit</th>
                <th scope="col">Kategori</th>
                <th scope="col" class="text-center">Total Stok</th>
                <th scope="col" class="text-center">Tersedia</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end" style="width: 160px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($books as $book)
                <tr>
                  <td>
                    <img src="{{ $book->cover_url }}" alt="Sampul {{ $book->title }}" class="rounded shadow-xs" style="width: 48px; height: 64px; object-fit: cover;" />
                  </td>
                  <td>
                    <div class="fw-bold text-body">{{ $book->title }}</div>
                    <div class="text-secondary small font-monospace">{{ $book->book_code }}</div>
                    @if ($book->isbn)
                      <div class="text-secondary small">ISBN: {{ $book->isbn }}</div>
                    @endif
                  </td>
                  <td>
                    <div class="text-body">{{ $book->author_name }}</div>
                    <div class="text-secondary small">{{ $book->publisher ?? '—' }} ({{ $book->publication_year ?? '—' }})</div>
                  </td>
                  <td>
                    @if ($book->category)
                      <span class="badge text-bg-light border text-secondary">{{ $book->category->name }}</span>
                    @else
                      <span class="text-secondary small">—</span>
                    @endif
                  </td>
                  <td class="text-center fw-bold">{{ $book->total_stock }}</td>
                  <td class="text-center">
                    @php
                      $available = $book->available_stock;
                    @endphp
                    @if ($available > 0)
                      <span class="badge text-bg-success">{{ $available }}</span>
                    @else
                      <span class="badge text-bg-danger">Habis (0)</span>
                    @endif
                  </td>
                  <td>
                    @if ($book->is_active)
                      <span class="badge text-bg-success">Aktif</span>
                    @else
                      <span class="badge text-bg-secondary">Nonaktif</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="btn-group btn-group-sm">
                      <a href="{{ route('admin.buku.show', $book->id) }}" class="btn btn-outline-secondary" title="Detail">
                        <i class="bi bi-eye"></i>
                      </a>
                      <a href="{{ route('admin.buku.edit', $book->id) }}" class="btn btn-outline-primary" title="Ubah">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal-{{ $book->id }}" title="Hapus">
                        <i class="bi bi-trash"></i>
                      </button>
                    </div>

                    <div class="modal fade" id="deleteModal-{{ $book->id }}" tabindex="-1" aria-labelledby="deleteLabel-{{ $book->id }}" aria-hidden="true">
                      <div class="modal-dialog text-start">
                        <div class="modal-content">
                          <div class="modal-header">
                            <h3 class="modal-title fs-5" id="deleteLabel-{{ $book->id }}">Konfirmasi Hapus Buku</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                          </div>
                          <div class="modal-body">
                            Apakah Anda yakin ingin menghapus atau mengarsipkan buku <strong>{{ $book->title }}</strong> ({{ $book->book_code }})?
                            <div class="alert alert-warning small mt-2 mb-0">
                              <i class="bi bi-info-circle me-1"></i> Buku yang memiliki riwayat transaksi akan diarsipkan secara aman untuk menjaga keutuhan laporan perpustakaan.
                            </div>
                          </div>
                          <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <form action="{{ route('admin.buku.destroy', $book->id) }}" method="POST" class="d-inline">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus Buku</button>
                            </form>
                          </div>
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="p-3 border-top d-flex justify-content-between align-items-center">
          <div class="text-secondary small">
            Menampilkan {{ $books->firstItem() ?? 0 }} - {{ $books->lastItem() ?? 0 }} dari {{ $books->total() }} buku
          </div>
          {{ $books->links('pagination::bootstrap-5') }}
        </div>
      @else
        <div class="py-5 text-center text-secondary">
          <i class="bi bi-book fs-1 mb-2 d-block"></i>
          <h3 class="fs-6 fw-bold text-body">Tidak Ada Buku Ditemukan</h3>
          <p class="small mb-3">Tidak ada data buku yang sesuai dengan kriteria pencarian Anda.</p>
          <a href="{{ route('admin.buku.create') }}" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Tambah Buku Baru
          </a>
        </div>
      @endif
    </div>
  </div>
@endsection

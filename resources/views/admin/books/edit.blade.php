@extends('layouts.admin')

@section('title', 'Ubah Data Buku')
@section('page_title', 'Ubah Data Buku')
@section('page_subtitle', 'Perbarui informasi dan stok eksemplar buku katalog perpustakaan')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.buku.index') }}" class="text-decoration-none">Buku</a></li>
  <li class="breadcrumb-item active" aria-current="page">Ubah</li>
@endsection

@section('content')
  <div class="card border-0 shadow-sm max-w-4xl">
    <div class="card-header bg-transparent py-3">
      <h2 class="card-title fs-5 fw-bold mb-0">Formulir Ubah Buku: {{ $book->title }}</h2>
    </div>

    <div class="card-body">
      <div id="categorySuccessToast" class="alert alert-success alert-dismissible fade show d-none align-items-center mb-3" role="alert">
        <i class="bi bi-check-circle-fill fs-5 me-2" aria-hidden="true"></i>
        <div id="categorySuccessToastMessage" class="flex-grow-1"></div>
        <button type="button" class="btn-close" aria-label="Tutup" onclick="this.parentElement.classList.add('d-none')"></button>
      </div>

      <form method="POST" action="{{ route('admin.buku.update', $book->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label class="form-label fw-semibold">Kode Buku</label>
            <div class="form-control-plaintext fw-bold font-monospace px-3 py-2 rounded border bg-body-secondary text-body">{{ $book->book_code }}</div>
            <div class="form-text small">Kode buku bersifat tetap dan tidak dapat diubah.</div>
          </div>

          <div class="col-12 col-md-4">
            <label for="isbn" class="form-label fw-semibold">ISBN <span class="text-secondary small">(Opsional)</span></label>
            <input type="text" id="isbn" name="isbn" value="{{ old('isbn', $book->isbn) }}" class="form-control @error('isbn') is-invalid @enderror" />
            @error('isbn')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-4">
            <label for="category_id" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <select id="category_id" name="category_id" class="form-select flex-grow-1 @error('category_id') is-invalid @enderror">
                @if ($categories->isEmpty())
                  <option value="">Belum ada kategori. Tambahkan kategori terlebih dahulu.</option>
                @else
                  <option value="">Pilih Kategori</option>
                  @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $book->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                  @endforeach
                @endif
              </select>
              <button
                type="button"
                id="btnBukaModalKategori"
                class="btn btn-outline-primary text-nowrap d-inline-flex align-items-center justify-content-center"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahKategori"
              >
                <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
              </button>
            </div>
            @error('category_id')
              <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="mb-3">
          <label for="title" class="form-label fw-semibold">Judul Buku <span class="text-danger">*</span></label>
          <input type="text" id="title" name="title" value="{{ old('title', $book->title) }}" class="form-control @error('title') is-invalid @enderror" required />
          @error('title')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label for="author_name" class="form-label fw-semibold">Nama Penulis <span class="text-danger">*</span></label>
            <input type="text" id="author_name" name="author_name" value="{{ old('author_name', $book->author_name) }}" class="form-control @error('author_name') is-invalid @enderror" required />
            @error('author_name')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-md-6">
            <label for="publisher" class="form-label fw-semibold">Penerbit</label>
            <input type="text" id="publisher" name="publisher" value="{{ old('publisher', $book->publisher) }}" class="form-control @error('publisher') is-invalid @enderror" />
            @error('publisher')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-sm-4">
            <label for="publication_year" class="form-label fw-semibold">Tahun Terbit</label>
            <input type="number" id="publication_year" name="publication_year" value="{{ old('publication_year', $book->publication_year) }}" class="form-control @error('publication_year') is-invalid @enderror" min="1800" max="{{ date('Y') }}" />
            @error('publication_year')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-sm-4">
            <label for="shelf_location" class="form-label fw-semibold">Lokasi Rak</label>
            <input type="text" id="shelf_location" name="shelf_location" value="{{ old('shelf_location', $book->shelf_location) }}" class="form-control @error('shelf_location') is-invalid @enderror" />
            @error('shelf_location')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>

          <div class="col-12 col-sm-4">
            <label for="total_stock" class="form-label fw-semibold">Stok Total (Eksemplar) <span class="text-danger">*</span></label>
            <input type="number" id="total_stock" name="total_stock" value="{{ old('total_stock', $book->total_stock) }}" class="form-control @error('total_stock') is-invalid @enderror" min="0" required />
            <div class="form-text small">Sedang dipinjam: <strong>{{ $book->active_loans_count }}</strong> eksemplar.</div>
            @error('total_stock')
              <div class="invalid-feedback">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="mb-3">
          <label for="cover_image" class="form-label fw-semibold">Sampul Buku</label>
          <div class="d-flex align-items-center gap-3 mb-2">
            <img src="{{ $book->cover_url }}" alt="Sampul saat ini" class="rounded shadow-xs border" style="width: 60px; height: 80px; object-fit: cover;" />
            <div class="flex-grow-1">
              <input type="file" id="cover_image" name="cover_image" class="form-control @error('cover_image') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" />
              <div class="form-text small">Kosongkan jika tidak ingin mengubah sampul (JPEG, PNG, WebP maks 2MB).</div>
              @if ($book->cover_image)
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" name="remove_cover_image" id="remove_cover_image" value="1" />
                  <label class="form-check-label small text-danger" for="remove_cover_image">
                    <i class="bi bi-trash me-1"></i> Hapus gambar sampul saat ini
                  </label>
                </div>
              @endif
            </div>
          </div>
          @error('cover_image')
            <div class="invalid-feedback d-block">{{ $message }}</div>
          @enderror
        </div>

        <div class="mb-3">
          <label for="description" class="form-label fw-semibold">Deskripsi / Sinopsis</label>
          <textarea id="description" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $book->description) }}</textarea>
          @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
          @enderror
        </div>

        <div class="form-check form-switch mb-4">
          <input type="hidden" name="is_active" value="0" />
          <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" {{ old('is_active', $book->is_active ? '1' : '0') == '1' ? 'checked' : '' }} />
          <label class="form-check-label fw-semibold" for="is_active">Status aktif buku di katalog perpustakaan</label>
        </div>

        <div class="d-flex justify-content-between align-items-center border-top pt-3">
          <a href="{{ route('admin.buku.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Batal
          </a>
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-save me-1"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>

  @include('admin.books._category_modal')
@endsection

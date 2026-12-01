@extends('layouts.admin')

@section('title', 'Kelola Kategori Buku')
@section('page_title', 'Kelola Kategori Buku')
@section('page_subtitle', 'Tambah, perbarui, dan kelola taksonomi kategori koleksi perpustakaan')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('admin.buku.index') }}" class="text-decoration-none">Buku</a></li>
  <li class="breadcrumb-item active" aria-current="page">Kategori</li>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12 col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Tambah Kategori Baru</h2>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('admin.kategori.store') }}">
            @csrf
            <div class="mb-3">
              <label for="new_category_name" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
              <input type="text" id="new_category_name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Contoh: Arsitektur Perangkat Lunak" maxlength="100" required />
              @error('name')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>
            <button type="submit" class="btn btn-primary w-100">
              <i class="bi bi-plus-circle me-1"></i> Simpan Kategori
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <form method="GET" action="{{ route('admin.kategori.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-7">
              <div class="input-group">
                <span class="input-group-text bg-body-tertiary"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama kategori..." />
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
                <i class="bi bi-funnel me-1"></i> Filter
              </button>
              @if (request()->hasAny(['search', 'per_page']))
                <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary" title="Reset">
                  <i class="bi bi-arrow-counterclockwise"></i>
                </a>
              @endif
            </div>
          </form>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3">
          <h2 class="card-title fs-5 fw-bold mb-0">Daftar Kategori Tersedia</h2>
        </div>
        <div class="card-body p-0">
          @if ($categories->isNotEmpty())
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th scope="col" class="text-center" style="width: 50px;">#</th>
                    <th scope="col">Nama Kategori</th>
                    <th scope="col" class="text-center">Jumlah Buku</th>
                    <th scope="col" class="text-end" style="width: 150px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($categories as $index => $category)
                    <tr>
                      <td class="text-center text-secondary small">{{ $categories->firstItem() + $index }}</td>
                      <td class="fw-semibold">{{ $category->name }}</td>
                      <td class="text-center">
                        <span class="badge text-bg-light border text-secondary">{{ $category->books_count }} buku</span>
                      </td>
                      <td class="text-end">
                        <div class="btn-group btn-group-sm">
                          <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCategoryModal-{{ $category->id }}" title="Ubah Nama">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteCategoryModal-{{ $category->id }}" title="Hapus">
                            <i class="bi bi-trash"></i>
                          </button>
                        </div>

                        <div class="modal fade" id="editCategoryModal-{{ $category->id }}" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog text-start">
                            <form method="POST" action="{{ route('admin.kategori.update', $category->id) }}" class="modal-content">
                              @csrf
                              @method('PUT')
                              <div class="modal-header">
                                <h3 class="modal-title fs-5">Ubah Nama Kategori</h3>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                              </div>
                              <div class="modal-body">
                                <label for="cat-edit-{{ $category->id }}" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                                <input type="text" id="cat-edit-{{ $category->id }}" name="name" value="{{ $category->name }}" class="form-control" maxlength="100" required />
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                              </div>
                            </form>
                          </div>
                        </div>

                        <div class="modal fade" id="deleteCategoryModal-{{ $category->id }}" tabindex="-1" aria-hidden="true">
                          <div class="modal-dialog text-start">
                            <div class="modal-content">
                              <div class="modal-header">
                                <h3 class="modal-title fs-5">Hapus Kategori</h3>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                              </div>
                              <div class="modal-body">
                                Apakah Anda yakin ingin menghapus kategori <strong>{{ $category->name }}</strong>?
                                @if ($category->books_count > 0)
                                  <div class="alert alert-danger small mt-2 mb-0">
                                    <i class="bi bi-exclamation-triangle me-1"></i> Kategori masih digunakan oleh {{ $category->books_count }} buku dan tidak dapat dihapus.
                                  </div>
                                @endif
                              </div>
                              <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                @if ($category->books_count > 0)
                                  <button type="button" class="btn btn-danger btn-sm" disabled>Ya, Hapus</button>
                                @else
                                  <form action="{{ route('admin.kategori.destroy', $category->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Ya, Hapus</button>
                                  </form>
                                @endif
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

            <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="text-secondary small">
                Menampilkan {{ $categories->firstItem() ?? 0 }} - {{ $categories->lastItem() ?? 0 }} dari {{ $categories->total() }} kategori
              </div>
              {{ $categories->links('pagination::bootstrap-5') }}
            </div>
          @else
            <div class="py-5 text-center text-secondary">
              <i class="bi bi-tags fs-1 mb-2 d-block"></i>
              <h3 class="fs-6 fw-bold text-body">Belum Ada Kategori</h3>
              <p class="small mb-0">Tambahkan kategori baru melalui formulir di sebelah kiri.</p>
            </div>
          @endif
        </div>
      </div>
    </div>
  </div>
@endsection

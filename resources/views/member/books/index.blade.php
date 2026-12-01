@extends('layouts.member')

@section('title', 'Katalog Buku Perpustakaan')

@section('content')
  <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Katalog Buku Perpustakaan</h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-1">Temukan koleksi buku akademik, referensi, dan bacaan umum</p>
    </div>
  </div>

  <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-xs">
    <form method="GET" action="{{ route('member.buku.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-center">
      <div class="lg:col-span-4">
        <div class="relative">
          <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
            <x-icon name="search" class="h-4 w-4" />
          </div>
          <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul buku, penulis, ISBN, kode..." class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-4 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" />
        </div>
      </div>

      <div class="lg:col-span-3">
        <select name="category_id" class="w-full rounded-xl border border-slate-300 bg-white py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
          <option value="">Semua Kategori</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
              {{ $cat->name }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="lg:col-span-2">
        <select name="availability" class="w-full rounded-xl border border-slate-300 bg-white py-2.5 px-3.5 text-xs sm:text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
          <option value="">Semua Stok</option>
          <option value="available" {{ request('availability') === 'available' ? 'selected' : '' }}>Tersedia</option>
          <option value="unavailable" {{ request('availability') === 'unavailable' ? 'selected' : '' }}>Habis</option>
        </select>
      </div>

      <div class="lg:col-span-1">
        <select name="sort" aria-label="Urutkan buku" class="w-full rounded-xl border border-slate-300 bg-white py-2.5 px-2.5 text-xs sm:text-sm text-slate-700 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">
          <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>Terbaru</option>
          <option value="title_asc" {{ request('sort') === 'title_asc' ? 'selected' : '' }}>A–Z</option>
          <option value="stock_desc" {{ request('sort') === 'stock_desc' ? 'selected' : '' }}>Stok</option>
        </select>
      </div>

      <div class="flex items-center gap-2 lg:col-span-2">
        <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
          <x-icon name="filter" class="h-4 w-4" />
          <span>Filter</span>
        </button>
        @if (request()->hasAny(['search', 'category_id', 'availability', 'sort']))
          <a href="{{ route('member.buku.index') }}" title="Reset Filter" aria-label="Reset Filter" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-600 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            <x-icon name="reset" class="h-4 w-4" />
          </a>
        @endif
      </div>
    </form>
  </div>

  @if ($books->isNotEmpty())
    <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 sm:gap-6">
      @foreach ($books as $book)
        @php
          $isAlreadyBorrowed = in_array($book->id, $activeBorrowedBookIds);
          $available = $book->available_stock;
        @endphp
        <div class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden transition-all hover:shadow-md hover:border-slate-300">
          <div class="relative flex h-48 items-center justify-center bg-slate-50 p-4 border-b border-slate-100">
            <img src="{{ $book->cover_url }}" alt="Sampul {{ $book->title }}" class="max-h-40 max-w-full rounded-md shadow-xs object-contain" onerror="this.onerror=null;this.src='{{ asset('images/book-placeholder.svg') }}';" />
            <div class="absolute top-3 right-3">
              @if ($available > 0)
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                  <x-icon name="check-circle-solid" class="h-3 w-3" />
                  <span>Tersedia: {{ $available }}</span>
                </span>
              @else
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                  <x-icon name="x-circle-solid" class="h-3 w-3" />
                  <span>Habis</span>
                </span>
              @endif
            </div>
          </div>

          <div class="flex flex-1 flex-col justify-between p-4 sm:p-5">
            <div class="space-y-2">
              @if ($book->category)
                <span class="inline-block max-w-[130px] truncate rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 border border-slate-200">
                  {{ $book->category->name }}
                </span>
              @endif

              <h2 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2 min-h-[2.5rem]" title="{{ $book->title }}">
                <a href="{{ route('member.buku.show', $book->id) }}" class="hover:text-blue-600 transition-colors">
                  {{ $book->title }}
                </a>
              </h2>

              <p class="truncate text-xs text-slate-500">{{ $book->author_name }}</p>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
              <span class="font-mono text-xs text-slate-400">{{ $book->book_code }}</span>
              <a href="{{ route('member.buku.show', $book->id) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                Detail Buku
              </a>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 py-4 border-t border-slate-200">
      <div class="text-xs text-slate-500">
        Menampilkan {{ $books->firstItem() ?? 0 }} - {{ $books->lastItem() ?? 0 }} dari {{ $books->total() }} buku
      </div>
      {{ $books->links('pagination.member') }}
    </div>
  @else
    <div class="rounded-2xl border border-slate-200 bg-white py-14 px-4 text-center shadow-xs">
      <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
        <x-icon name="book" class="h-8 w-8" />
      </div>
      <h3 class="text-base font-bold text-slate-900 mb-1">Buku Tidak Ditemukan</h3>
      <p class="text-xs sm:text-sm text-slate-500 mb-4">Tidak ada buku yang sesuai dengan kata kunci pencarian Anda.</p>
      <div>
        <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
          <span>Tampilkan Semua Buku</span>
        </a>
      </div>
    </div>
  @endif
@endsection

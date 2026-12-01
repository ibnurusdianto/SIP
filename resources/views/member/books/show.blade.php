@extends('layouts.member')

@section('title', 'Detail Buku - ' . $book->title)

@section('content')
  <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-slate-500">
    <a href="{{ route('member.dashboard') }}" class="hover:text-blue-600 transition-colors">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('member.buku.index') }}" class="hover:text-blue-600 transition-colors">Katalog Buku</a>
    <span class="text-slate-300">/</span>
    <span class="truncate font-medium text-slate-800 max-w-[200px] sm:max-w-md" aria-current="page">{{ $book->title }}</span>
  </nav>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-4 space-y-6">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs text-center">
        <div class="mx-auto mb-5 flex h-64 max-w-[220px] items-center justify-center rounded-xl bg-slate-50 p-4 border border-slate-100 shadow-xs">
          <img src="{{ $book->cover_url }}" alt="Sampul {{ $book->title }}" class="max-h-56 max-w-full rounded-md object-contain shadow-xs" onerror="this.onerror=null;this.src='{{ asset('images/book-placeholder.svg') }}';" />
        </div>

        <div class="mb-5">
          @if ($book->available_stock > 0)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3.5 py-1.5 text-xs font-bold text-emerald-800 border border-emerald-200">
              <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" />
              <span>Tersedia ({{ $book->available_stock }} eksemplar)</span>
            </span>
          @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-3.5 py-1.5 text-xs font-bold text-rose-800 border border-rose-200">
              <x-icon name="x-circle" class="h-4 w-4 text-rose-600" />
              <span>Stok Habis (Sedang Dipinjam)</span>
            </span>
          @endif
        </div>

        @if ($canBorrow)
          <button type="button" data-modal-target="#confirmBorrowModal" class="inline-flex w-full min-h-12 items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
            <x-icon name="journal-plus" class="h-5 w-5" />
            <span>Pinjam Buku Ini</span>
          </button>
        @else
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-left text-xs leading-relaxed text-slate-600">
            <div class="flex items-start gap-2">
              <x-icon name="info" class="h-4 w-4 shrink-0 text-slate-500 mt-0.5" />
              <span>{{ $cannotBorrowReason }}</span>
            </div>
          </div>
        @endif
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-3.5">
          <h3 class="text-sm font-bold text-slate-900">Informasi Katalog</h3>
        </div>
        <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Kode Buku:</dt>
            <dd class="font-mono font-bold text-slate-900">{{ $book->book_code }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">ISBN:</dt>
            <dd class="text-slate-800">{{ $book->isbn ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Kategori:</dt>
            <dd class="font-medium text-slate-800">{{ $book->category->name ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Penerbit:</dt>
            <dd class="text-slate-800">{{ $book->publisher ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Tahun Terbit:</dt>
            <dd class="text-slate-800">{{ $book->publication_year ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Lokasi Rak:</dt>
            <dd>
              <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700 border border-slate-200">
                {{ $book->shelf_location ?? '—' }}
              </span>
            </dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Stok Total:</dt>
            <dd class="font-semibold text-slate-900">{{ $book->total_stock }} eksemplar</dd>
          </div>
        </dl>
      </div>
    </div>

    <div class="lg:col-span-8">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
        <div class="flex items-center gap-2 mb-3">
          @if ($book->category)
            <span class="rounded-md bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 border border-blue-100">
              {{ $book->category->name }}
            </span>
          @endif
          <span class="font-mono text-xs text-slate-400">{{ $book->book_code }}</span>
        </div>

        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl mb-2">
          {{ $book->title }}
        </h1>
        <p class="text-sm text-slate-500 mb-6">
          Karya <strong class="font-semibold text-slate-800">{{ $book->author_name }}</strong>
        </p>

        <div class="mb-8 space-y-3">
          <h2 class="text-base font-bold text-slate-900 sm:text-lg">Sinopsis & Deskripsi</h2>
          @if ($book->description)
            <div class="text-sm leading-relaxed text-slate-700 whitespace-pre-line">
              {{ $book->description }}
            </div>
          @else
            <p class="text-sm italic text-slate-400">Belum ada sinopsis tertulis untuk buku ini.</p>
          @endif
        </div>

        <div class="rounded-2xl border border-blue-100 bg-blue-50/50 p-5 space-y-2.5">
          <h3 class="text-sm font-bold text-blue-900 flex items-center gap-2">
            <x-icon name="clock" class="h-4 w-4 text-blue-600" />
            <span>Ketentuan Peminjaman Buku Ini:</span>
          </h3>
          <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-slate-600">
            <li>Masa peminjaman adalah <strong class="text-slate-800">{{ $loanDurationDays ?? 7 }} hari kalender</strong> terhitung sejak hari transaksi.</li>
            <li>Pengembalian buku dilakukan secara fisik ke meja petugas perpustakaan.</li>
            <li>Keterlambatan pengembalian dikenakan denda sebesar <strong class="text-slate-800">Rp {{ number_format($dailyFineRate ?? 1000, 0, ',', '.') }} per hari keterlambatan</strong>.</li>
          </ul>
        </div>
      </div>
    </div>
  </div>

  @if ($canBorrow)
    <div id="confirmBorrowModal" role="dialog" aria-modal="true" aria-labelledby="confirmBorrowLabel" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-xs">
      <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-150">
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
          <h3 id="confirmBorrowLabel" class="text-base font-bold text-slate-900 sm:text-lg">
            Konfirmasi Peminjaman Buku
          </h3>
          <button type="button" data-modal-close aria-label="Tutup dialog" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            <x-icon name="x-mark" class="h-5 w-5" />
          </button>
        </div>

        <div class="p-6 space-y-4">
          <p class="text-xs sm:text-sm text-slate-600">Anda akan meminjam buku berikut:</p>
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="font-bold text-sm sm:text-base text-slate-900">{{ $book->title }}</div>
            <div class="text-xs text-slate-500 mt-0.5">{{ $book->author_name }} ({{ $book->book_code }})</div>
          </div>

          <form id="borrowForm" method="POST" action="{{ route('member.peminjaman.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="book_id" value="{{ $book->id }}" />

            <div>
              <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1.5">
                Catatan Peminjaman <span class="font-normal text-slate-400">(Opsional)</span>
              </label>
              <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Keperluan tugas akhir..." class="w-full rounded-xl border border-slate-300 bg-white p-3 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20"></textarea>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900 flex items-start gap-2.5">
              <x-icon name="alert-triangle" class="h-4 w-4 shrink-0 text-amber-600 mt-0.5" />
              <span>Batas pengembalian buku adalah <strong class="font-bold">{{ app(\App\Services\LendingService::class)->getNow()->addDays($loanDurationDays ?? 7)->format('d F Y') }}</strong>. Pastikan buku dirawat dengan baik.</span>
            </div>
          </form>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/50 px-6 py-4">
          <button type="button" data-modal-close class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            Batal
          </button>
          <button type="submit" form="borrowForm" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            <x-icon name="check" class="h-4 w-4" />
            <span>Ya, Pinjam Buku</span>
          </button>
        </div>
      </div>
    </div>
  @endif
@endsection

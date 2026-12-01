@extends('layouts.member')

@section('title', 'Dashboard Anggota')

@section('content')
  @if (! $isUserActive)
    <div role="alert" class="mb-6 flex items-start justify-between gap-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 sm:p-5 text-amber-900 shadow-xs">
      <div class="flex items-start gap-3.5">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
          <x-icon name="alert-triangle" class="h-6 w-6" />
        </div>
        <div class="space-y-1">
          <div class="text-sm font-bold text-amber-950 sm:text-base">Status Akun Anda Sedang Nonaktif</div>
          <p class="text-xs sm:text-sm text-amber-800 leading-relaxed">
            Akun Anda saat ini dinonaktifkan oleh administrator. Anda tetap dapat menjelajahi koleksi buku perpustakaan, namun tidak dapat melakukan peminjaman buku baru sampai akun diaktifkan kembali oleh petugas.
          </p>
        </div>
      </div>
      <button type="button" data-dismiss="alert" aria-label="Tutup pemberitahuan" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-amber-700 hover:bg-amber-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-600">
        <x-icon name="x-mark" class="h-5 w-5" />
      </button>
    </div>
  @endif

  @if (($unpaidFinesCount ?? 0) > 0)
    <div role="alert" class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border border-rose-200 bg-rose-50 p-4 sm:p-5 text-rose-900 shadow-xs">
      <div class="flex items-start gap-3.5">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
          <x-icon name="cash" class="h-6 w-6" />
        </div>
        <div class="space-y-1">
          <div class="text-sm font-bold text-rose-950 sm:text-base">Tagihan Denda Belum Lunas</div>
          <p class="text-xs sm:text-sm text-rose-800 leading-relaxed">
            Anda memiliki <strong>{{ $unpaidFinesCount }} transaksi</strong> dengan total denda belum lunas sebesar <strong>Rp {{ number_format($totalUnpaidFine ?? 0, 0, ',', '.') }}</strong>. Silakan selesaikan pembayaran di meja petugas perpustakaan.
          </p>
        </div>
      </div>
      <a href="{{ route('member.peminjaman.index', ['status' => 'returned']) }}" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600">
        <span>Lihat Rincian</span>
        <x-icon name="arrow-right" class="h-4 w-4" />
      </a>
    </div>
  @endif

  <div class="relative mb-6 overflow-hidden rounded-2xl border border-blue-700 bg-gradient-to-br from-blue-700 via-blue-800 to-indigo-900 p-6 sm:p-8 md:p-10 text-white shadow-md">
    <div aria-hidden="true" class="pointer-events-none absolute -right-12 -bottom-12 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>
    <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
      <div class="max-w-2xl space-y-3">
        <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-semibold tracking-wide text-blue-100 backdrop-blur-xs border border-white/20">
          Portal Anggota Mahasiswa
        </span>
        <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl md:text-4xl">
          Halo, {{ auth()->user()->name }}!
        </h1>
        <p class="text-sm sm:text-base text-blue-100/90 leading-relaxed">
          Selamat datang di Sistem Informasi Perpustakaan. Pantau sirkulasi peminjaman Anda dan jelajahi katalog buku ilmiah.
        </p>
        <div class="flex flex-wrap gap-3 pt-2">
          <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-blue-700 shadow-sm transition-colors hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-blue-800">
            <x-icon name="search" class="h-4 w-4" />
            <span>Jelajahi Buku</span>
          </a>
          <a href="{{ route('member.peminjaman.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/30 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white backdrop-blur-xs transition-colors hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-blue-800">
            <x-icon name="clock" class="h-4 w-4" />
            <span>Riwayat Pinjam Saya</span>
          </a>
        </div>
      </div>
      <div class="hidden md:flex shrink-0 items-center justify-center pr-4">
        <div class="flex h-28 w-28 items-center justify-center rounded-3xl bg-white/10 text-white/40 border border-white/15 backdrop-blur-xs shadow-inner">
          <x-icon name="book" class="h-16 w-16" />
        </div>
      </div>
    </div>
  </div>

  <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 sm:gap-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pinjaman Aktif</span>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 border border-blue-100">
          <x-icon name="catalog" class="h-5 w-5" />
        </span>
      </div>
      <div class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl mb-1">
        {{ $activeLoansCount }} / {{ $settings->max_active_loans ?? 3 }}
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">
        Batas maksimum: {{ $settings->max_active_loans ?? 3 }} buku aktif secara bersamaan.
      </p>
    </div>

    <div class="rounded-2xl border {{ $overdueLoansCount > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-slate-200 bg-white' }} p-5 sm:p-6 shadow-xs">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Buku Terlambat</span>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $overdueLoansCount > 0 ? 'bg-rose-100 text-rose-600 border border-rose-200' : 'bg-emerald-50 text-emerald-600 border border-emerald-100' }}">
          <x-icon name="{{ $overdueLoansCount > 0 ? 'alert-triangle' : 'shield' }}" class="h-5 w-5" />
        </span>
      </div>
      <div class="text-2xl font-bold tracking-tight {{ $overdueLoansCount > 0 ? 'text-rose-600' : 'text-emerald-600' }} sm:text-3xl mb-1">
        {{ $overdueLoansCount }} Buku
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">
        @if ($overdueLoansCount > 0)
          Harap segera kembalikan ke perpustakaan untuk menghindari akumulasi denda.
        @else
          Semua buku yang sedang Anda pinjam masih dalam masa batas kembali.
        @endif
      </p>
    </div>

    <div class="rounded-2xl border {{ $totalOngoingEstimatedFine > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200 bg-white' }} p-5 sm:p-6 shadow-xs sm:col-span-2 lg:col-span-1">
      <div class="flex items-center justify-between gap-2 mb-3">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Estimasi Denda Berjalan</span>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 border border-amber-200">
          <x-icon name="cash" class="h-5 w-5" />
        </span>
      </div>
      <div class="text-2xl font-bold tracking-tight {{ $totalOngoingEstimatedFine > 0 ? 'text-rose-600' : 'text-slate-900' }} sm:text-3xl mb-1">
        Rp {{ number_format($totalOngoingEstimatedFine, 0, ',', '.') }}
      </div>
      <p class="text-xs text-slate-500 leading-relaxed">
        Estimasi denda saat ini (Rp {{ number_format($settings->daily_fine_rate ?? 1000, 0, ',', '.') }} / hari keterlambatan).
      </p>
    </div>
  </div>

  <div class="mb-8 grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-8">
      <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6">
          <h2 class="text-base font-bold text-slate-900 sm:text-lg">Buku yang Sedang Anda Pinjam</h2>
          <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
            {{ $activeLoansCount }} Buku
          </span>
        </div>

        <div>
          @if ($activeLoans->isNotEmpty())
            <div class="overflow-x-auto">
              <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th scope="col" class="px-5 py-3.5">Judul Buku</th>
                    <th scope="col" class="px-4 py-3.5">Tgl Pinjam</th>
                    <th scope="col" class="px-4 py-3.5">Jatuh Tempo</th>
                    <th scope="col" class="px-4 py-3.5">Status</th>
                    <th scope="col" class="px-4 py-3.5">Estimasi Denda</th>
                    <th scope="col" class="px-5 py-3.5 text-right">Rincian</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                  @foreach ($activeLoans as $item)
                    <tr class="transition-colors hover:bg-slate-50/80 {{ $item->is_overdue ? 'bg-rose-50/40' : '' }}">
                      <td class="px-5 py-4">
                        <div class="font-bold text-slate-900 max-w-[220px] truncate" title="{{ $item->book->title }}">
                          {{ $item->book->title }}
                        </div>
                        <div class="font-mono text-xs text-slate-500">{{ $item->book->book_code }}</div>
                      </td>
                      <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                        {{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-4 text-xs font-semibold text-rose-600">
                        {{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}
                      </td>
                      <td class="whitespace-nowrap px-4 py-4">
                        @if ($item->is_overdue)
                          <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-700 border border-rose-200">
                            Terlambat {{ $item->days_late }} hari
                          </span>
                        @else
                          <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-700 border border-blue-200">
                            Dipinjam
                          </span>
                        @endif
                      </td>
                      <td class="whitespace-nowrap px-4 py-4">
                        @php
                          $fine = $item->calculated_fine;
                        @endphp
                        @if ($fine > 0)
                          <span class="text-xs font-bold text-rose-600">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                        @else
                          <span class="text-xs text-slate-500">Rp 0</span>
                        @endif
                      </td>
                      <td class="whitespace-nowrap px-5 py-4 text-right">
                        <a href="{{ route('member.peminjaman.show', $item->id) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                          Detail
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @else
            <div class="py-12 px-4 text-center">
              <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                <x-icon name="inbox" class="h-7 w-7" />
              </div>
              <p class="text-sm font-medium text-slate-600 mb-4">Saat ini Anda tidak memiliki peminjaman buku aktif.</p>
              <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                <x-icon name="search" class="h-4 w-4" />
                <span>Cari Buku untuk Dipinjam</span>
              </a>
            </div>
          @endif
        </div>
      </div>
    </div>

    <div class="lg:col-span-4">
      <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs h-full">
        <h3 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
          <span>Aturan Peminjaman Perpustakaan</span>
        </h3>
        <ul class="space-y-4 text-xs sm:text-sm">
          <li class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 border border-blue-100">
              <x-icon name="calendar" class="h-4 w-4" />
            </span>
            <div>
              <strong class="font-semibold text-slate-900 block">Durasi Pinjam:</strong>
              <span class="text-slate-600">Maksimal {{ $settings->loan_duration_days ?? 7 }} hari kalender per buku.</span>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 border border-blue-100">
              <x-icon name="collection" class="h-4 w-4" />
            </span>
            <div>
              <strong class="font-semibold text-slate-900 block">Batas Peminjaman:</strong>
              <span class="text-slate-600">Maksimal {{ $settings->max_active_loans ?? 3 }} buku aktif secara bersamaan.</span>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 border border-amber-200">
              <x-icon name="coin" class="h-4 w-4" />
            </span>
            <div>
              <strong class="font-semibold text-slate-900 block">Denda Keterlambatan:</strong>
              <span class="text-slate-600">Rp {{ number_format($settings->daily_fine_rate ?? 1000, 0, ',', '.') }} per hari keterlambatan.</span>
            </div>
          </li>
          <li class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100">
              <x-icon name="building" class="h-4 w-4" />
            </span>
            <div>
              <strong class="font-semibold text-slate-900 block">Pengembalian:</strong>
              <span class="text-slate-600">Diserahkan langsung ke petugas perpustakaan untuk verifikasi fisik buku.</span>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 md:p-8 shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-5 mb-6">
      <div>
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
          <x-icon name="stars" class="h-5 w-5 text-amber-500" />
          <span>Koleksi Buku Baru</span>
        </h2>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Koleksi judul terbaru yang baru ditambahkan ke perpustakaan</p>
      </div>
      <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-blue-600 bg-white px-4 py-2 text-xs font-semibold text-blue-600 shadow-xs transition-colors hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 self-start sm:self-auto">
        <span>Lihat Semua Buku</span>
        <x-icon name="arrow-right" class="h-3.5 w-3.5" />
      </a>
    </div>

    @if ($featuredBooks->isNotEmpty())
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
        @foreach ($featuredBooks as $book)
          @php
            $available = $book->available_stock;
          @endphp
          <div class="flex flex-col rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden transition-all hover:shadow-md hover:border-slate-300">
            <div class="relative flex h-48 items-center justify-center bg-slate-50 p-4 border-b border-slate-100">
              <img src="{{ $book->cover_url }}"
                   alt="Sampul buku {{ $book->title }}"
                   class="max-h-40 max-w-full rounded-md shadow-xs object-contain"
                   loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                   onerror="this.onerror=null;this.src='{{ asset('images/book-placeholder.svg') }}';" />
              <div class="absolute top-3 right-3">
                @if ($available > 0)
                  <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                    <x-icon name="check-circle-solid" class="h-3 w-3" />
                    <span>Tersedia ({{ $available }})</span>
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
                <div class="flex items-center justify-between gap-2">
                  @if ($book->category)
                    <span class="inline-block max-w-[130px] truncate rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 border border-blue-100">
                      {{ $book->category->name }}
                    </span>
                  @else
                    <span class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 border border-slate-200">
                      Umum
                    </span>
                  @endif
                  <span class="font-mono text-xs text-slate-400">{{ $book->book_code }}</span>
                </div>

                <h3 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2 min-h-[2.5rem]" title="{{ $book->title }}">
                  <a href="{{ route('member.buku.show', $book->id) }}" class="hover:text-blue-600 transition-colors">
                    {{ $book->title }}
                  </a>
                </h3>

                <p class="truncate text-xs text-slate-500" title="{{ $book->author_name ?? 'Penulis tidak diketahui' }}">
                  {{ $book->author_name ?? 'Penulis tidak diketahui' }}
                </p>

                @if (! empty($book->publication_year))
                  <p class="text-xs text-slate-400">
                    Tahun {{ $book->publication_year }}
                  </p>
                @endif
              </div>

              <div class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                @if (! $isUserActive)
                  <div class="rounded-lg bg-amber-50 p-2 text-center text-[11px] font-semibold text-amber-800 border border-amber-200">
                    Akun nonaktif
                  </div>
                @endif
                <a href="{{ route('member.buku.show', $book->id) }}" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 hover:border-blue-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                  <x-icon name="eye" class="h-4 w-4" />
                  <span>Detail Buku</span>
                </a>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @else
      <div class="py-12 text-center text-slate-500">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
          <x-icon name="book" class="h-7 w-7" />
        </div>
        <p class="text-sm font-medium text-slate-700 mb-4">Belum ada koleksi buku yang dapat ditampilkan.</p>
        <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
          <x-icon name="catalog" class="h-4 w-4" />
          <span>Buka Katalog Buku</span>
        </a>
      </div>
    @endif
  </div>
@endsection

@extends('layouts.member')

@section('title', 'Rincian Transaksi Peminjaman')

@section('content')
  <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-slate-500">
    <a href="{{ route('member.dashboard') }}" class="hover:text-blue-600 transition-colors">Dashboard</a>
    <span class="text-slate-300">/</span>
    <a href="{{ route('member.peminjaman.index') }}" class="hover:text-blue-600 transition-colors">Peminjaman Saya</a>
    <span class="text-slate-300">/</span>
    <span class="font-mono font-medium text-slate-800" aria-current="page">{{ $loanItem->loan->loan_code }}</span>
  </nav>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-4">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs text-center">
        <div class="mx-auto mb-4 flex h-52 max-w-[170px] items-center justify-center rounded-xl bg-slate-50 p-3 border border-slate-100 shadow-xs">
          <img src="{{ $loanItem->book->cover_url }}" alt="Sampul {{ $loanItem->book->title }}" class="max-h-44 max-w-full rounded-md object-contain shadow-xs" onerror="this.onerror=null;this.src='{{ asset('images/book-placeholder.svg') }}';" />
        </div>
        <h2 class="text-base font-bold text-slate-900 leading-snug mb-1">{{ $loanItem->book->title }}</h2>
        <p class="text-xs text-slate-500 mb-3">{{ $loanItem->book->author_name }}</p>
        <div class="mb-4">
          <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700 border border-slate-200">
            {{ $loanItem->book->book_code }}
          </span>
        </div>

        <div>
          @if ($loanItem->status === 'returned')
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3.5 py-1.5 text-xs font-bold text-emerald-800 border border-emerald-200">
              <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" />
              <span>Telah Dikembalikan</span>
            </span>
          @elseif ($loanItem->is_overdue)
            <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-100 px-3.5 py-1.5 text-xs font-bold text-rose-800 border border-rose-200">
              <x-icon name="alert-octagon" class="h-4 w-4 text-rose-600" />
              <span>Terlambat {{ $loanItem->days_late }} Hari</span>
            </span>
          @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-3.5 py-1.5 text-xs font-bold text-blue-800 border border-blue-200">
              <x-icon name="clock" class="h-4 w-4 text-blue-600" />
              <span>Sedang Dipinjam</span>
            </span>
          @endif
        </div>
      </div>
    </div>

    <div class="lg:col-span-8">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs space-y-6">
        <div>
          <h2 class="text-lg font-bold text-slate-900 mb-4">Informasi Peminjaman</h2>
          <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
              <span class="block text-xs text-slate-500 mb-1">Nomor Transaksi:</span>
              <span class="font-mono text-sm font-bold text-slate-900">{{ $loanItem->loan->loan_code }}</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
              <span class="block text-xs text-slate-500 mb-1">Status Saat Ini:</span>
              <span class="text-sm font-bold text-slate-900">{{ $loanItem->status_label }}</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
              <span class="block text-xs text-slate-500 mb-1">Tanggal Peminjaman:</span>
              <span class="text-sm font-semibold text-slate-800">{{ $loanItem->borrowed_at ? $loanItem->borrowed_at->format('d F Y') : '—' }}</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
              <span class="block text-xs text-slate-500 mb-1">Batas Pengembalian (Jatuh Tempo):</span>
              <span class="text-sm font-bold text-rose-600">{{ $loanItem->due_on ? $loanItem->due_on->format('d F Y') : '—' }}</span>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 sm:col-span-2">
              <span class="block text-xs text-slate-500 mb-1">Tanggal Dikembalikan:</span>
              <span class="text-sm font-semibold text-emerald-700">{{ $loanItem->returned_at ? $loanItem->returned_at->format('d F Y H:i') : 'Belum Dikembalikan' }}</span>
            </div>
          </div>
        </div>

        <div>
          <h2 class="text-lg font-bold text-slate-900 mb-4">Informasi Denda</h2>
          <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:items-center">
              <div class="space-y-1.5 text-xs sm:text-sm text-slate-600">
                <div>Tarif keterlambatan: <strong class="font-semibold text-slate-900">Rp {{ number_format($loanItem->daily_fine_rate ?? 1000, 0, ',', '.') }} / hari</strong></div>
                <div>Keterlambatan: <strong class="font-semibold text-slate-900">{{ $loanItem->days_late }} hari</strong></div>
                <div>Status Nominal: <strong class="font-semibold text-slate-900">{{ $loanItem->status === 'returned' ? 'Denda final (buku telah kembali)' : 'Estimasi denda berjalan' }}</strong></div>
              </div>

              <div class="border-t sm:border-t-0 sm:border-l border-slate-200 pt-3 sm:pt-0 sm:pl-6 text-left sm:text-right">
                <span class="block text-xs text-slate-500 mb-1">
                  {{ $loanItem->status === 'returned' ? 'Denda Final Tercatat:' : 'Estimasi Denda Berjalan:' }}
                </span>
                <div class="text-2xl sm:text-3xl font-bold {{ $loanItem->calculated_fine > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                  Rp {{ number_format($loanItem->calculated_fine, 0, ',', '.') }}
                </div>
                @if ($loanItem->status === 'returned' && $loanItem->fine && $loanItem->fine->final_amount > 0)
                  <div class="mt-2">
                    @if ($loanItem->fine->payment_status === 'paid')
                      <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 border border-emerald-200">
                        Lunas{{ $loanItem->fine->paid_at ? ' (' . $loanItem->fine->paid_at->format('d/m/Y') . ')' : '' }}
                      </span>
                    @else
                      <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800 border border-amber-200">
                        Belum Lunas
                      </span>
                    @endif
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>

        @if ($loanItem->status === 'borrowed')
          <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-xs sm:text-sm leading-relaxed text-blue-900 flex items-start gap-3">
            <x-icon name="info" class="h-5 w-5 shrink-0 text-blue-600 mt-0.5" />
            <span>Untuk mengembalikan buku, silakan serahkan fisik buku ke meja sirkulasi perpustakaan. Petugas admin akan memverifikasi fisik buku dan menyelesaikan transaksi Anda di sistem.</span>
          </div>
        @endif

        <div class="pt-2">
          <a href="{{ route('member.peminjaman.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            <x-icon name="arrow-left" class="h-4 w-4" />
            <span>Kembali ke Riwayat</span>
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection

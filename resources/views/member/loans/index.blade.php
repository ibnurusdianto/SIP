@extends('layouts.member')

@section('title', 'Peminjaman Saya')

@section('content')
  <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Riwayat Peminjaman Saya</h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-1">Daftar peminjaman aktif dan arsip buku yang pernah Anda pinjam</p>
    </div>
    <div>
      <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
        <x-icon name="search" class="h-4 w-4" />
        <span>Pinjam Buku Baru</span>
      </a>
    </div>
  </div>

  @if (($totalUnpaidFine ?? 0) > 0)
    <div role="alert" class="mb-6 flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs sm:text-sm text-rose-900 shadow-xs">
      <x-icon name="cash" class="h-5 w-5 shrink-0 text-rose-600 mt-0.5" />
      <div>
        Anda memiliki total tagihan denda belum lunas sebesar <strong class="font-bold">Rp {{ number_format($totalUnpaidFine ?? 0, 0, ',', '.') }}</strong>. Silakan selesaikan pembayaran melalui petugas perpustakaan.
      </div>
    </div>
  @endif

  <div class="mb-6 flex flex-wrap gap-2">
    <a href="{{ route('member.peminjaman.index') }}" class="inline-flex items-center rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ !request('status') ? 'bg-blue-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
      Semua Transaksi
    </a>
    <a href="{{ route('member.peminjaman.index', ['status' => 'borrowed']) }}" class="inline-flex items-center rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ request('status') === 'borrowed' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
      Sedang Dipinjam
    </a>
    <a href="{{ route('member.peminjaman.index', ['status' => 'overdue']) }}" class="inline-flex items-center rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ request('status') === 'overdue' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
      Terlambat
    </a>
    <a href="{{ route('member.peminjaman.index', ['status' => 'returned']) }}" class="inline-flex items-center rounded-xl px-4 py-2 text-xs sm:text-sm font-semibold transition-colors {{ request('status') === 'returned' ? 'bg-blue-600 text-white shadow-xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-50' }}">
      Sudah Dikembalikan
    </a>
  </div>

  <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    @if ($loans->isNotEmpty())
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
          <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
            <tr>
              <th scope="col" class="px-5 py-3.5 w-36">Kode Transaksi</th>
              <th scope="col" class="px-4 py-3.5">Buku</th>
              <th scope="col" class="px-4 py-3.5">Tanggal Pinjam</th>
              <th scope="col" class="px-4 py-3.5">Jatuh Tempo</th>
              <th scope="col" class="px-4 py-3.5">Tanggal Kembali</th>
              <th scope="col" class="px-4 py-3.5">Status</th>
              <th scope="col" class="px-4 py-3.5">Informasi Denda</th>
              <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            @foreach ($loans as $item)
              <tr class="transition-colors hover:bg-slate-50/80 {{ $item->is_overdue ? 'bg-rose-50/40' : '' }}">
                <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-xs text-slate-900">
                  {{ $item->loan->loan_code }}
                </td>
                <td class="px-4 py-4">
                  <div class="font-bold text-slate-900 max-w-[220px] truncate" title="{{ $item->book->title }}">
                    {{ $item->book->title }}
                  </div>
                  <div class="font-mono text-xs text-slate-400">{{ $item->book->book_code }}</div>
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                  {{ $item->borrowed_at ? $item->borrowed_at->format('d/m/Y') : '—' }}
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-xs font-semibold text-rose-600">
                  {{ $item->due_on ? $item->due_on->format('d/m/Y') : '—' }}
                </td>
                <td class="whitespace-nowrap px-4 py-4 text-xs text-slate-600">
                  {{ $item->returned_at ? $item->returned_at->format('d/m/Y') : 'Belum Kembali' }}
                </td>
                <td class="whitespace-nowrap px-4 py-4">
                  @if ($item->status === 'returned')
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 border border-emerald-200">
                      Dikembalikan
                    </span>
                  @elseif ($item->is_overdue)
                    <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800 border border-rose-200">
                      Terlambat ({{ $item->days_late }} hari)
                    </span>
                  @else
                    <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-800 border border-blue-200">
                      Dipinjam
                    </span>
                  @endif
                </td>
                <td class="whitespace-nowrap px-4 py-4">
                  @php
                    $fine = $item->calculated_fine;
                  @endphp
                  @if ($fine > 0)
                    <div>
                      <span class="text-xs font-bold text-rose-600">Rp {{ number_format($fine, 0, ',', '.') }}</span>
                      <div class="text-[11px] text-slate-400">
                        @if ($item->status === 'returned' && $item->fine)
                          <span class="font-semibold {{ $item->fine->payment_status === 'paid' ? 'text-emerald-600' : 'text-amber-600' }}">
                            {{ $item->fine->payment_status === 'paid' ? 'Lunas' : 'Belum Lunas' }}
                          </span>
                        @else
                          {{ $item->status === 'returned' ? 'Denda final' : 'Estimasi berjalan' }}
                        @endif
                      </div>
                    </div>
                  @else
                    <span class="text-xs text-slate-500">Rp 0</span>
                  @endif
                </td>
                <td class="whitespace-nowrap px-5 py-4 text-right">
                  <a href="{{ route('member.peminjaman.show', $item->id) }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                    Rincian
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4 border-t border-slate-100">
        <div class="text-xs text-slate-500">
          Menampilkan {{ $loans->firstItem() ?? 0 }} - {{ $loans->lastItem() ?? 0 }} dari {{ $loans->total() }} riwayat peminjaman
        </div>
        {{ $loans->links('pagination.member') }}
      </div>
    @else
      <div class="py-14 px-4 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
          <x-icon name="clock" class="h-8 w-8" />
        </div>
        <h3 class="text-base font-bold text-slate-900 mb-1">Belum Ada Transaksi</h3>
        <p class="text-xs sm:text-sm text-slate-500 mb-4">Tidak ada riwayat peminjaman yang sesuai dengan kategori ini.</p>
        <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
          <span>Lihat Katalog Buku</span>
        </a>
      </div>
    @endif
  </div>
@endsection

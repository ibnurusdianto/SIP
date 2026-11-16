@extends('layouts.member')

@section('title', 'Notifikasi Saya')

@section('content')
  <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Notifikasi Perpustakaan</h1>
      <p class="text-xs sm:text-sm text-slate-500 mt-1">Pemberitahuan penting mengenai masa pengembalian buku dan denda</p>
    </div>
    @if ($notifications->contains(fn($n) => !$n->isRead()))
      <form action="{{ route('member.notifikasi.mark-all-read') }}" method="POST">
        @csrf
        <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-blue-600 bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-blue-600 shadow-xs transition-colors hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
          <x-icon name="check-all" class="h-4 w-4" />
          <span>Tandai Semua Sudah Dibaca</span>
        </button>
      </form>
    @endif
  </div>

  <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    @if ($notifications->isNotEmpty())
      <div class="divide-y divide-slate-100">
        @foreach ($notifications as $notif)
          @php
            $isRead = $notif->isRead();
          @endphp
          <div class="p-5 sm:p-6 transition-colors {{ $isRead ? 'bg-white' : 'bg-blue-50/30' }}">
            <div class="flex items-start justify-between gap-4">
              <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $notif->type === 'overdue' ? 'bg-rose-100 text-rose-600 border border-rose-200' : 'bg-blue-100 text-blue-600 border border-blue-200' }}">
                  <x-icon name="{{ $notif->type === 'overdue' ? 'alert-octagon' : 'bell' }}" class="h-5 w-5" />
                </span>

                <div class="space-y-1.5">
                  <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ $notif->title }}</h2>
                    @if (!$isRead)
                      <span class="inline-flex items-center rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white shadow-xs">
                        Baru
                      </span>
                    @endif
                  </div>

                  <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $notif->message }}</p>

                  @if ($notif->loanItem)
                    <div class="inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600 shadow-2xs">
                      <span class="font-semibold text-slate-800">{{ $notif->loanItem->book->title ?? 'Buku' }}</span>
                      <span class="text-slate-300">&bull;</span>
                      <span>Jatuh tempo: <strong class="text-rose-600 font-semibold">{{ $notif->loanItem->due_on ? $notif->loanItem->due_on->format('d/m/Y') : '—' }}</strong></span>
                      <span class="text-slate-300">&bull;</span>
                      <span>Estimasi denda saat ini: <strong class="text-rose-600 font-bold">Rp {{ number_format($notif->loanItem->calculated_fine, 0, ',', '.') }}</strong></span>
                    </div>
                  @endif

                  <div class="text-[11px] text-slate-400">
                    {{ $notif->created_at->diffForHumans() }}
                  </div>
                </div>
              </div>

              <div>
                @if (!$isRead)
                  <form action="{{ route('member.notifikasi.read', $notif->id) }}" method="POST">
                    @csrf
                    <button type="submit" title="Tandai Sudah Dibaca" aria-label="Tandai Sudah Dibaca" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                      <x-icon name="check2" class="h-3.5 w-3.5" />
                      <span>Dibaca</span>
                    </button>
                  </form>
                @endif
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-4 border-t border-slate-100">
        <div class="text-xs text-slate-500">
          Menampilkan {{ $notifications->firstItem() ?? 0 }} - {{ $notifications->lastItem() ?? 0 }} dari {{ $notifications->total() }} notifikasi
        </div>
        {{ $notifications->links('pagination.member') }}
      </div>
    @else
      <div class="py-14 px-4 text-center">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
          <x-icon name="bell-slash" class="h-8 w-8" />
        </div>
        <h3 class="text-base font-bold text-slate-900 mb-1">Tidak Ada Notifikasi</h3>
        <p class="text-xs sm:text-sm text-slate-500">Anda tidak memiliki pemberitahuan atau peringatan keterlambatan saat ini.</p>
      </div>
    @endif
  </div>
@endsection

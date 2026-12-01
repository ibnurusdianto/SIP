<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Anggota') | Sistem Informasi Perpustakaan</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased flex flex-col selection:bg-blue-600 selection:text-white">
    @php
        $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
        $currentUser = auth()->user();
        $userInitial = strtoupper(substr($currentUser->name ?? 'A', 0, 1));
    @endphp

    <a href="#konten-utama" class="sr-only rounded-lg bg-blue-700 px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:outline-none focus:ring-4 focus:ring-blue-300">
        Lewati ke konten utama
    </a>

    <header class="sticky top-0 z-30 border-b border-blue-800 bg-blue-700 text-white shadow-xs">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                <div class="flex items-center gap-6">
                    <a href="{{ route('member.dashboard') }}" class="flex items-center gap-2.5 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-blue-700">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-blue-700 shadow-xs">
                            <x-icon name="book" class="h-5 w-5" />
                        </span>
                        <span class="text-lg font-bold tracking-tight text-white">SIP Perpustakaan</span>
                    </a>

                    <nav aria-label="Navigasi Utama" class="hidden md:flex md:items-center md:gap-1">
                        <a href="{{ route('member.dashboard') }}" class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white {{ request()->routeIs('member.dashboard') ? 'bg-blue-800 text-white font-semibold shadow-xs' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                            <x-icon name="dashboard" class="h-4 w-4" />
                            <span>Dashboard</span>
                        </a>
                        <a href="{{ route('member.buku.index') }}" class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white {{ request()->routeIs('member.buku.*') ? 'bg-blue-800 text-white font-semibold shadow-xs' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                            <x-icon name="catalog" class="h-4 w-4" />
                            <span>Katalog Buku</span>
                        </a>
                        <a href="{{ route('member.peminjaman.index') }}" class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white {{ request()->routeIs('member.peminjaman.*') ? 'bg-blue-800 text-white font-semibold shadow-xs' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                            <x-icon name="clock" class="h-4 w-4" />
                            <span>Peminjaman Saya</span>
                        </a>
                    </nav>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('member.notifikasi.index') }}" aria-label="Notifikasi ({{ $unreadCount }} belum dibaca)" class="relative inline-flex h-10 w-10 items-center justify-center rounded-lg text-blue-100 transition-colors hover:bg-blue-600 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <x-icon name="bell" class="h-5 w-5" />
                        @if ($unreadCount > 0)
                            <span class="absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white shadow-xs">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <div class="relative">
                        <button type="button" id="member-user-dropdown-btn" aria-expanded="false" aria-haspopup="true" aria-label="Menu akun anggota" class="flex items-center gap-2.5 rounded-lg p-1.5 text-left text-sm font-semibold text-white transition-colors hover:bg-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            @if ($currentUser && $currentUser->profile_photo_url)
                                <img src="{{ $currentUser->profile_photo_url }}" alt="" class="h-8 w-8 rounded-full object-cover border border-blue-400" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
                                <span class="hidden h-8 w-8 items-center justify-center rounded-full bg-white text-sm font-bold text-blue-700">
                                    {{ $userInitial }}
                                </span>
                            @else
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white text-sm font-bold text-blue-700">
                                    {{ $userInitial }}
                                </span>
                            @endif
                            <span class="hidden lg:inline-block max-w-[140px] truncate">{{ $currentUser->name ?? 'Anggota' }}</span>
                            <svg class="h-4 w-4 shrink-0 text-blue-200" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </button>

                        <div id="member-user-dropdown-menu" class="hidden absolute right-0 mt-2 w-64 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 text-slate-800 shadow-lg ring-1 ring-black/5 z-50">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($currentUser && $currentUser->profile_photo_url)
                                        <img src="{{ $currentUser->profile_photo_url }}" alt="" class="h-10 w-10 rounded-full object-cover border border-slate-200" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-flex';" />
                                        <span class="hidden h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                                            {{ $userInitial }}
                                        </span>
                                    @else
                                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                                            {{ $userInitial }}
                                        </span>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-bold text-slate-900">{{ $currentUser->name }}</div>
                                        <div class="truncate text-xs text-slate-500">{{ $currentUser->email }}</div>
                                    </div>
                                </div>
                                <div class="mt-2.5">
                                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700 border border-blue-200">Mahasiswa</span>
                                </div>
                            </div>

                            <div class="py-1">
                                <a href="{{ route('member.profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 hover:text-blue-600 {{ request()->routeIs('member.profile.*') ? 'bg-blue-50 font-semibold text-blue-700' : '' }}">
                                    <x-icon name="user" class="h-4 w-4 text-blue-600" />
                                    <span>Profil Saya</span>
                                </a>
                                <a href="{{ route('member.peminjaman.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 hover:text-blue-600">
                                    <x-icon name="clock" class="h-4 w-4 text-blue-600" />
                                    <span>Riwayat Pinjam</span>
                                </a>
                                <a href="{{ route('member.notifikasi.index') }}" class="flex items-center justify-between px-4 py-2 text-sm text-slate-700 transition-colors hover:bg-slate-50 hover:text-blue-600">
                                    <div class="flex items-center gap-2.5">
                                        <x-icon name="bell" class="h-4 w-4 text-amber-500" />
                                        <span>Notifikasi</span>
                                    </div>
                                    @if ($unreadCount > 0)
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">
                                            {{ $unreadCount }}
                                        </span>
                                    @endif
                                </a>
                            </div>

                            <div class="border-t border-slate-100 pt-1">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2 text-left text-sm font-semibold text-rose-600 transition-colors hover:bg-rose-50">
                                        <x-icon name="logout" class="h-4 w-4" />
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <button type="button" id="member-mobile-menu-btn" aria-controls="member-mobile-menu" aria-expanded="false" aria-label="Buka menu navigasi" class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-blue-100 hover:bg-blue-600 hover:text-white md:hidden focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                        <span id="member-menu-icon-open">
                            <x-icon name="menu" class="h-6 w-6" />
                        </span>
                        <span id="member-menu-icon-close" class="hidden">
                            <x-icon name="x-mark" class="h-6 w-6" />
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <div id="member-mobile-menu" class="hidden border-t border-blue-800 bg-blue-700 px-4 pt-3 pb-4 md:hidden space-y-1">
            <a href="{{ route('member.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('member.dashboard') ? 'bg-blue-800 text-white font-semibold' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                <x-icon name="dashboard" class="h-5 w-5" />
                <span>Dashboard</span>
            </a>
            <a href="{{ route('member.buku.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('member.buku.*') ? 'bg-blue-800 text-white font-semibold' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                <x-icon name="catalog" class="h-5 w-5" />
                <span>Katalog Buku</span>
            </a>
            <a href="{{ route('member.peminjaman.index') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('member.peminjaman.*') ? 'bg-blue-800 text-white font-semibold' : 'text-blue-100 hover:bg-blue-600 hover:text-white' }}">
                <x-icon name="clock" class="h-5 w-5" />
                <span>Peminjaman Saya</span>
            </a>

            <div class="border-t border-blue-800 pt-3 mt-2 space-y-1">
                <a href="{{ route('member.profile.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-blue-100 hover:bg-blue-600 hover:text-white">
                    <x-icon name="user" class="h-5 w-5" />
                    <span>Profil Saya</span>
                </a>
                <a href="{{ route('member.notifikasi.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2 text-sm font-medium text-blue-100 hover:bg-blue-600 hover:text-white">
                    <div class="flex items-center gap-3">
                        <x-icon name="bell" class="h-5 w-5" />
                        <span>Notifikasi</span>
                    </div>
                    @if ($unreadCount > 0)
                        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-xs font-bold text-white">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>
                <form action="{{ route('logout') }}" method="POST" class="pt-1">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-semibold text-rose-200 hover:bg-rose-600 hover:text-white">
                        <x-icon name="logout" class="h-5 w-5" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main id="konten-utama" tabindex="-1" class="flex-1 py-6 sm:py-8 focus:outline-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div role="alert" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs">
                    <div class="flex items-start gap-3">
                        <x-icon name="check-circle" class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" />
                        <div class="text-sm font-medium leading-relaxed">{{ session('success') }}</div>
                    </div>
                    <button type="button" data-dismiss="alert" aria-label="Tutup pemberitahuan" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600">
                        <x-icon name="x-mark" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @if (session('info'))
                <div role="alert" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-blue-900 shadow-xs">
                    <div class="flex items-start gap-3">
                        <x-icon name="info-circle" class="h-5 w-5 shrink-0 text-blue-600 mt-0.5" />
                        <div class="text-sm font-medium leading-relaxed">{{ session('info') }}</div>
                    </div>
                    <button type="button" data-dismiss="alert" aria-label="Tutup pemberitahuan" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-blue-600 hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                        <x-icon name="x-mark" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="mb-6 flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-rose-900 shadow-xs">
                    <div class="flex items-start gap-3">
                        <x-icon name="alert-triangle" class="h-5 w-5 shrink-0 text-rose-600 mt-0.5" />
                        <div class="text-sm font-medium leading-relaxed">{{ session('error') }}</div>
                    </div>
                    <button type="button" data-dismiss="alert" aria-label="Tutup pemberitahuan" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-rose-600 hover:bg-rose-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600">
                        <x-icon name="x-mark" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="mt-auto border-t border-slate-200 bg-white py-4 text-xs text-slate-500">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                Hak Cipta &copy; {{ date('Y') }} <strong class="font-semibold text-slate-700">Sistem Informasi Perpustakaan</strong>.
            </div>
            <div>
                Portal Anggota Mahasiswa
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

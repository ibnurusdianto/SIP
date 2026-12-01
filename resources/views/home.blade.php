<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta
      name="description"
      content="Sistem Informasi Perpustakaan Hasna Putri Ramadhani."
    />

    <title>Sistem Informasi Perpustakaan | Hasna Putri Ramadhani</title>

    @vite('resources/css/app.css')
  </head>

  <body
    class="min-h-screen bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100"
  >
    <a
      href="#konten-utama"
      class="sr-only rounded-lg bg-lime-700 px-4 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:outline-none focus:ring-4 focus:ring-lime-300"
    >
      Lewati ke konten utama
    </a>

    <header
      class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900"
    >
      <div
        class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6 sm:px-6 lg:px-8"
      >
        <a
          href="{{ url('/') }}"
          aria-label="Beranda Sistem Informasi Perpustakaan"
          class="w-fit shrink-0 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-4 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
        >
          <span
            class="block text-sm font-medium tracking-wide text-gray-600 dark:text-gray-300"
          >
            Sistem Informasi
          </span>
          <span
            class="block text-xl font-bold tracking-tight text-lime-700 sm:text-2xl dark:text-lime-300"
          >
            Perpustakaan
          </span>
        </a>

        <nav aria-label="Navigasi utama" class="w-full sm:w-auto">
          <ul class="flex flex-wrap items-center gap-3 sm:gap-4">
            @auth
              <li class="min-w-0 flex-1 sm:flex-none">
                <a
                  href="{{ route('dashboard') }}"
                  class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-lime-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
                >
                  Buka Dashboard
                </a>
              </li>
            @else
              <li class="min-w-0 flex-1 sm:flex-none">
                <a
                  href="{{ route('login') }}"
                  class="inline-flex min-h-11 w-full items-center justify-center rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:border-lime-700 hover:bg-lime-50 hover:text-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:border-gray-700 dark:text-gray-200 dark:hover:border-lime-400 dark:hover:bg-gray-800 dark:hover:text-lime-300 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
                >
                  Masuk
                </a>
              </li>

              <li class="min-w-0 flex-1 sm:flex-none">
                <a
                  href="{{ route('daftar') }}"
                  class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-lime-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
                >
                  Daftar
                </a>
              </li>
            @endauth
          </ul>
        </nav>
      </div>
    </header>

    <main id="konten-utama" tabindex="-1" class="focus:outline-none">
      <section
        aria-labelledby="judul-utama"
        class="relative isolate overflow-hidden px-4 py-16 sm:px-6 sm:py-24 lg:px-8 lg:py-32"
      >
        <div
          aria-hidden="true"
          class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-96 bg-gradient-to-b from-lime-100/70 to-transparent dark:from-lime-950/40"
        ></div>

        <div class="mx-auto max-w-4xl text-center">
          <div
            class="mb-8 inline-flex h-16 w-16 items-center justify-center rounded-2xl border border-lime-200 bg-lime-100 text-lime-800 sm:h-20 sm:w-20 dark:border-lime-800 dark:bg-lime-950 dark:text-lime-300"
          >
            <svg
              xmlns="http://www.w3.org/2000/svg"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="1.5"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
              focusable="false"
              class="h-8 w-8 sm:h-10 sm:w-10"
            >
              <path d="M12 7v14" />
              <path
                d="M3 3h5a4 4 0 0 1 4 4 4 4 0 0 1 4-4h5v16h-5a4 4 0 0 0-4 2 4 4 0 0 0-4-2H3V3Z"
              />
            </svg>
          </div>

          <h1
            id="judul-utama"
            class="text-3xl font-bold leading-tight tracking-tight text-gray-950 sm:text-5xl lg:text-6xl dark:text-white"
          >
            Sistem Informasi
            <span class="block">Perpustakaan</span>
            <span
              class="mt-4 block text-2xl leading-snug text-lime-700 sm:text-4xl lg:text-5xl dark:text-lime-300"
            >
              Hasna Putri Ramadhani
            </span>
          </h1>

          <p
            class="mx-auto mt-6 max-w-2xl text-base leading-8 text-gray-600 sm:text-lg dark:text-gray-300"
          >
            Sistem Informasi Perpustakaan yang dapat digunakan untuk mengelola data buku, data anggota, serta proses peminjaman dan pengembalian buku secara online.
          </p>

          <div
            class="mx-auto mt-9 flex max-w-sm flex-col justify-center gap-3 sm:mt-10 sm:max-w-none sm:flex-row sm:gap-4"
          >
            @auth
              <a
                href="{{ route('dashboard') }}"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-lime-700 px-7 py-3.5 text-base font-semibold text-white shadow-sm transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-4 focus-visible:ring-offset-gray-50 motion-reduce:transition-none sm:w-auto dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-950"
              >
                Buka Panel Dashboard
              </a>
            @else
              <a
                href="{{ route('login') }}"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-lime-700 px-7 py-3.5 text-base font-semibold text-white shadow-sm transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-4 focus-visible:ring-offset-gray-50 motion-reduce:transition-none sm:w-auto dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-950"
              >
                Masuk ke Sistem
              </a>
              <a
                href="{{ route('daftar') }}"
                class="inline-flex min-h-12 w-full items-center justify-center rounded-xl border border-gray-300 bg-white px-7 py-3.5 text-base font-semibold text-gray-700 shadow-sm transition-colors hover:border-lime-700 hover:bg-lime-50 hover:text-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-4 focus-visible:ring-offset-gray-50 motion-reduce:transition-none sm:w-auto dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:border-lime-400 dark:hover:bg-gray-800 dark:hover:text-lime-300 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-950"
              >
                Daftar Anggota Mahasiswa
              </a>
            @endauth
          </div>
        </div>
      </section>

      <section aria-labelledby="fitur-unggulan" class="border-t border-gray-200 bg-white px-4 py-14 sm:px-6 lg:px-8 dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto max-w-6xl">
          <div class="mx-auto mb-10 max-w-2xl text-center">
            <h2 id="fitur-unggulan" class="text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl dark:text-white">
              Layanan Sirkulasi Perpustakaan Terpadu
            </h2>
            <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
              Dirancang untuk memudahkan anggota mencari koleksi serta membantu petugas mengelola inventaris dan pelaporan secara akurat.
            </p>
          </div>

          <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
            <article class="rounded-2xl border border-gray-200 bg-gray-50/70 p-6 dark:border-gray-800 dark:bg-gray-800/40">
              <h3 class="text-base font-bold text-gray-950 dark:text-white">Katalog &amp; Stok Real-Time</h3>
              <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                Pencarian judul, pengarang, ISBN, kode buku, dan ketersediaan eksemplar fisik secara langsung.
              </p>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-gray-50/70 p-6 dark:border-gray-800 dark:bg-gray-800/40">
              <h3 class="text-base font-bold text-gray-950 dark:text-white">Sirkulasi &amp; Pengingat Otomatis</h3>
              <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                Pencatatan peminjaman dengan validasi kuota, tanggal jatuh tempo otomatis, dan notifikasi keterlambatan.
              </p>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-gray-50/70 p-6 dark:border-gray-800 dark:bg-gray-800/40">
              <h3 class="text-base font-bold text-gray-950 dark:text-white">Rekapitulasi Denda &amp; Laporan</h3>
              <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                Pelacakan denda keterlambatan transparan serta ekspor laporan resmi ke format PDF dan CSV.
              </p>
            </article>
          </div>
        </div>
      </section>
    </main>
  </body>
</html>
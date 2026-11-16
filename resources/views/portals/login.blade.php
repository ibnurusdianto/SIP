<!DOCTYPE html>
<html lang="id">
  <head>
    @php
      $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    @endphp
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta
      name="description"
      content="Masuk ke Sistem Informasi Perpustakaan Hasna Putri Ramadhani."
    />

    <title>Masuk | Sistem Informasi Perpustakaan</title>

    @vite('resources/css/app.css')
  </head>

  <body
    class="bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100"
  >
    <main
      class="relative isolate flex min-h-screen items-center justify-center px-4 py-8 sm:px-6 sm:py-12"
    >
      <div
        aria-hidden="true"
        class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-96 bg-gradient-to-b from-lime-100/70 to-transparent dark:from-lime-950/40"
      ></div>

      <div class="w-full max-w-md">
        <a
          href="{{ url('/') }}"
          class="mx-auto mb-6 flex min-h-11 w-fit items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition-colors hover:text-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:text-gray-300 dark:hover:text-lime-300 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-950"
        >
          <svg
            class="h-4 w-4 shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            focusable="false"
          >
            <path d="m12 19-7-7 7-7M5 12h14" />
          </svg>
          Kembali ke beranda
        </a>

        <section
          aria-labelledby="judul-login"
          class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xl shadow-gray-200/40 sm:p-8 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none"
        >
          <header class="mb-8 text-center">
            <div
              class="mb-5 inline-flex h-14 w-14 items-center justify-center rounded-2xl border border-lime-200 bg-lime-100 text-lime-800 dark:border-lime-800 dark:bg-lime-950 dark:text-lime-300"
            >
              <svg
                class="h-7 w-7"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.75"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
                focusable="false"
              >
                <rect x="4" y="10" width="16" height="11" rx="2" />
                <path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3" />
              </svg>
            </div>

            <p
              class="mb-3 text-xs font-semibold uppercase leading-5 tracking-widest text-lime-800 dark:text-lime-300"
            >
              Sistem Informasi Perpustakaan
            </p>

            <h1
              id="judul-login"
              class="text-2xl font-bold leading-tight tracking-tight text-gray-950 sm:text-3xl dark:text-white"
            >
              Selamat datang kembali
            </h1>

            <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
              Silakan masukkan kredensial akun Anda untuk masuk ke sistem.
            </p>
          </header>

          @if (session('success'))
            <div class="mb-5 rounded-xl border border-lime-300 bg-lime-50 p-4 text-sm text-lime-900 dark:border-lime-800 dark:bg-lime-950/50 dark:text-lime-300" role="alert">
              {{ session('success') }}
            </div>
          @endif

          @if (session('error'))
            <div class="mb-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300" role="alert">
              {{ session('error') }}
            </div>
          @endif

          <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <div>
              <label
                for="email"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Alamat email
              </label>

              <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                autocapitalize="none"
                spellcheck="false"
                required
                value="{{ old('email') }}"
                placeholder="nama@email.com"
                class="min-h-12 w-full rounded-xl border @error('email') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('email')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <div
                class="mb-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2"
              >
                <label
                  for="password"
                  class="text-sm font-medium text-gray-700 dark:text-gray-200"
                >
                  Kata sandi
                </label>

                <span
                  class="text-xs text-gray-500 dark:text-gray-400"
                  title="Hubungi Petugas Perpustakaan untuk bantuan reset kata sandi"
                >
                  Lupa sandi? Hubungi Petugas
                </span>
              </div>

              <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                placeholder="Masukkan kata sandi"
                class="min-h-12 w-full rounded-xl border @error('password') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('password')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs leading-5 text-gray-600 dark:border-gray-800 dark:bg-gray-800/50 dark:text-gray-400">
              Pengalihan dashboard dilakukan secara otomatis berdasarkan peran akun Anda (Admin atau Anggota).
            </div>

            <button
              type="submit"
              class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-lime-700 px-5 py-3 text-base font-semibold text-white shadow-sm transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
            >
              Masuk
            </button>
          </form>

          <footer
            class="mt-7 border-t border-gray-200 pt-6 text-center dark:border-gray-800"
          >
            <p class="text-sm leading-6 text-gray-600 dark:text-gray-400">
              Belum memiliki akun?
              <a
                href="{{ route('daftar') }}"
                class="inline-block rounded font-semibold text-lime-800 underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 dark:text-lime-300 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
              >
                Daftar sekarang
              </a>
            </p>
          </footer>
        </section>
      </div>
    </main>
  </body>
</html>
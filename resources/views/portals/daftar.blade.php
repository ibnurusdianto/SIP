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
      content="Daftar sebagai anggota Sistem Informasi Perpustakaan Hasna Putri Ramadhani."
    />

    <title>Daftar | Sistem Informasi Perpustakaan</title>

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
          aria-labelledby="judul-daftar"
          class="rounded-2xl border border-gray-200 bg-white p-5 shadow-xl shadow-gray-200/40 sm:p-8 dark:border-gray-800 dark:bg-gray-900 dark:shadow-none"
        >
          <header class="mb-7 text-center">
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
                <circle cx="9" cy="7" r="4" />
                <path d="M2 21v-2a7 7 0 0 1 12-4.9M19 13v8M15 17h8" />
              </svg>
            </div>

            <p
              class="mb-3 text-xs font-semibold uppercase leading-5 tracking-widest text-lime-800 dark:text-lime-300"
            >
              Sistem Informasi Perpustakaan
            </p>

            <h1
              id="judul-daftar"
              class="text-2xl font-bold leading-tight tracking-tight text-gray-950 sm:text-3xl dark:text-white"
            >
              Buat akun anggota
            </h1>

            <p class="mt-3 text-sm leading-6 text-gray-600 dark:text-gray-400">
              Lengkapi data berikut untuk mendaftar dan mulai meminjam buku di
              perpustakaan.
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

          <form method="POST" action="{{ route('daftar') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
              <label
                for="name"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Nama lengkap
              </label>

              <input
                id="name"
                name="name"
                type="text"
                autocomplete="name"
                spellcheck="false"
                required
                value="{{ old('name') }}"
                placeholder="Masukkan nama lengkap"
                class="min-h-12 w-full rounded-xl border @error('name') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('name')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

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
                placeholder="nama@mahasiswa.ac.id"
                class="min-h-12 w-full rounded-xl border @error('email') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('email')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="student_number"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Nomor Induk Mahasiswa (NIM)
              </label>

              <input
                id="student_number"
                name="student_number"
                type="text"
                pattern="[A-Za-z0-9\-]+"
                title="Masukkan NIM menggunakan huruf, angka, atau tanda hubung."
                autocapitalize="none"
                spellcheck="false"
                required
                value="{{ old('student_number', old('nim')) }}"
                placeholder="Masukkan NIM"
                class="min-h-12 w-full rounded-xl border @error('student_number') border-red-500 @else @error('nim') border-red-500 @else border-gray-300 @enderror @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('student_number')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
              @error('nim')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="study_program"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Program studi <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
              </label>

              <input
                id="study_program"
                name="study_program"
                type="text"
                spellcheck="false"
                value="{{ old('study_program') }}"
                placeholder="Contoh: Teknik Informatika"
                class="min-h-12 w-full rounded-xl border @error('study_program') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('study_program')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="phone_number"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Nomor telepon <span class="text-xs font-normal text-gray-500 dark:text-gray-400">(opsional)</span>
              </label>

              <input
                id="phone_number"
                name="phone_number"
                type="tel"
                autocomplete="tel"
                value="{{ old('phone_number') }}"
                placeholder="Contoh: 081234567890"
                class="min-h-12 w-full rounded-xl border @error('phone_number') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('phone_number')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="profile_photo"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Foto Profil (Opsional)
              </label>

              <div class="flex items-center gap-4">
                <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-full border border-gray-200 bg-gray-100 dark:border-gray-700 dark:bg-gray-800">
                  <img
                    id="profile-photo-preview"
                    src=""
                    alt="Pratinjau foto profil"
                    class="hidden h-full w-full object-cover"
                  />
                  <div
                    id="profile-photo-placeholder"
                    class="flex h-full w-full items-center justify-center text-gray-400 dark:text-gray-500"
                  >
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="8" r="4" />
                      <path d="M4 20c0-4 4-6 8-6s8 2 8 6" />
                    </svg>
                  </div>
                </div>

                <div class="flex-1 space-y-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <label
                      for="profile_photo"
                      class="inline-flex cursor-pointer items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 shadow-sm transition-colors hover:bg-gray-50 focus-within:ring-2 focus-within:ring-lime-600 focus-within:ring-offset-2 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                    >
                      <span>Pilih Foto</span>
                      <input
                        id="profile_photo"
                        name="profile_photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                      />
                    </label>

                    <button
                      type="button"
                      id="cancel-photo-btn"
                      class="hidden inline-flex items-center justify-center rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-xs font-semibold text-gray-600 transition-colors hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      Batalkan Pilihan
                    </button>
                  </div>

                  <p class="text-xs text-gray-500 dark:text-gray-400">
                    Format JPG, PNG, atau WebP. Maksimal 2 MB.
                  </p>
                </div>
              </div>

              @error('profile_photo')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="password"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Kata sandi
              </label>

              <input
                id="password"
                name="password"
                type="password"
                autocomplete="new-password"
                required
                placeholder="Minimal 8 karakter"
                class="min-h-12 w-full rounded-xl border @error('password') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('password')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div>
              <label
                for="password_confirmation"
                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-200"
              >
                Konfirmasi kata sandi
              </label>

              <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                required
                placeholder="Ulangi kata sandi"
                class="min-h-12 w-full rounded-xl border @error('password_confirmation') border-red-500 @else border-gray-300 @enderror bg-white px-4 py-3 text-base text-gray-900 outline-none transition-colors placeholder:text-gray-500 focus:border-lime-700 focus:ring-2 focus:ring-lime-700/20 motion-reduce:transition-none dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-400 dark:focus:border-lime-400 dark:focus:ring-lime-400/20"
              />
              @error('password_confirmation')
                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
              @enderror
            </div>

            <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-xs leading-5 text-gray-600 dark:border-gray-800 dark:bg-gray-800/50 dark:text-gray-400">
              Pendaftaran publik diperuntukkan bagi <strong>Anggota (Mahasiswa)</strong>. Akun Administrator dikelola melalui prosedur khusus pengelola perpustakaan.
            </div>

            <button
              type="submit"
              class="inline-flex min-h-12 w-full items-center justify-center rounded-xl bg-lime-700 px-5 py-3 text-base font-semibold text-white shadow-sm transition-colors hover:bg-lime-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 motion-reduce:transition-none dark:bg-lime-300 dark:text-gray-950 dark:hover:bg-lime-400 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
            >
              Daftar sekarang
            </button>
          </form>

          <footer
            class="mt-7 border-t border-gray-200 pt-5 text-center dark:border-gray-800"
          >
            <p class="text-sm leading-6 text-gray-600 dark:text-gray-400">
              Sudah memiliki akun?
              <a
                href="{{ route('login') }}"
                class="inline-flex min-h-11 items-center rounded px-1 font-semibold text-lime-800 underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-lime-600 focus-visible:ring-offset-2 dark:text-lime-300 dark:focus-visible:ring-lime-400 dark:focus-visible:ring-offset-gray-900"
              >
                Masuk sekarang
              </a>
            </p>
          </footer>
        </section>
      </div>
    </main>
    <script>
      (function() {
        const input = document.getElementById('profile_photo');
        const preview = document.getElementById('profile-photo-preview');
        const placeholder = document.getElementById('profile-photo-placeholder');
        const cancelBtn = document.getElementById('cancel-photo-btn');
        let currentObjectUrl = null;

        if (input && preview && placeholder && cancelBtn) {
          input.addEventListener('change', function() {
            if (currentObjectUrl) {
              URL.revokeObjectURL(currentObjectUrl);
              currentObjectUrl = null;
            }
            if (this.files && this.files[0]) {
              currentObjectUrl = URL.createObjectURL(this.files[0]);
              preview.src = currentObjectUrl;
              preview.classList.remove('hidden');
              placeholder.classList.add('hidden');
              cancelBtn.classList.remove('hidden');
            } else {
              preview.src = '';
              preview.classList.add('hidden');
              placeholder.classList.remove('hidden');
              cancelBtn.classList.add('hidden');
            }
          });

          cancelBtn.addEventListener('click', function() {
            if (currentObjectUrl) {
              URL.revokeObjectURL(currentObjectUrl);
              currentObjectUrl = null;
            }
            input.value = '';
            preview.src = '';
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            cancelBtn.classList.add('hidden');
          });
        }
      })();
    </script>
  </body>
</html>
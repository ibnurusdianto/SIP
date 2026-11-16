@extends('layouts.member')

@section('title', 'Profil Saya')

@section('content')
  <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-slate-500">
    <a href="{{ route('member.dashboard') }}" class="hover:text-blue-600 transition-colors">Dashboard</a>
    <span class="text-slate-300">/</span>
    <span class="font-medium text-slate-800" aria-current="page">Profil Saya</span>
  </nav>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
    <div class="lg:col-span-4 space-y-6">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs text-center">
        <div class="mx-auto mb-4 flex h-20 w-20 items-center justify-center overflow-hidden rounded-full border-2 border-slate-200 bg-slate-100 shadow-sm">
          @if ($user->profile_photo_url)
            <img src="{{ $user->profile_photo_url }}" alt="Foto profil {{ $user->name }}" class="h-full w-full object-cover" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
            <span class="hidden h-full w-full items-center justify-center bg-blue-600 text-2xl font-bold text-white">
              {{ $user->initial }}
            </span>
          @else
            <span class="flex h-full w-full items-center justify-center bg-blue-600 text-2xl font-bold text-white">
              {{ $user->initial }}
            </span>
          @endif
        </div>
        <h2 class="text-base font-bold text-slate-900 leading-snug">{{ $user->name }}</h2>
        <p class="text-xs text-slate-500 mb-3">{{ $user->email }}</p>
        <div class="flex items-center justify-center gap-2 mb-5">
          <span class="inline-flex rounded-md bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 border border-slate-200">
            Mahasiswa
          </span>
          @if ($user->is_active)
            <span class="inline-flex rounded-md bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 border border-emerald-200">
              Akun Aktif
            </span>
          @else
            <span class="inline-flex rounded-md bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800 border border-rose-200">
              Akun Nonaktif
            </span>
          @endif
        </div>
        <div>
          <a href="{{ route('member.dashboard') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            <x-icon name="arrow-left" class="h-4 w-4" />
            <span>Kembali ke Dashboard</span>
          </a>
        </div>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-3.5">
          <h3 class="text-sm font-bold text-slate-900">Rincian Data Mahasiswa</h3>
        </div>
        <dl class="divide-y divide-slate-100 text-xs sm:text-sm">
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">NIM:</dt>
            <dd class="font-mono font-bold text-slate-900">{{ $member->student_number ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">No. Anggota:</dt>
            <dd class="font-mono text-slate-800">{{ $member->membership_number ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Program Studi:</dt>
            <dd class="text-slate-800">{{ $member->study_program ?? '—' }}</dd>
          </div>
          <div class="flex justify-between items-center py-3 px-5">
            <dt class="text-slate-500">Tgl Bergabung:</dt>
            <dd class="text-slate-800">{{ $member && $member->joined_on ? $member->joined_on->format('d/m/Y') : '—' }}</dd>
          </div>
        </dl>
      </div>
    </div>

    <div class="lg:col-span-8 space-y-6">
      <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 mb-5">Informasi Profil</h2>

        @if (session('profile_success'))
          <div role="alert" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs">
            <div class="flex items-start gap-2.5">
              <x-icon name="check-circle" class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" />
              <div class="text-xs sm:text-sm font-medium">{{ session('profile_success') }}</div>
            </div>
            <button type="button" data-dismiss="alert" aria-label="Tutup notifikasi" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-100">
              <x-icon name="x-mark" class="h-4 w-4" />
            </button>
          </div>
        @endif

        <form method="POST" action="{{ route('member.profile.update') }}" enctype="multipart/form-data" class="space-y-5">
          @csrf
          @method('PUT')

          <div class="border-b border-slate-100 pb-5">
            <label class="block text-xs sm:text-sm font-semibold text-slate-800 mb-3">Foto Profil (Opsional)</label>
            <div class="flex items-center gap-4">
              <div class="relative h-16 w-16 shrink-0 overflow-hidden rounded-full border-2 border-slate-200 bg-slate-100 shadow-xs">
                <img id="member-photo-preview" src="{{ $user->profile_photo_url ?? '' }}" alt="Pratinjau foto profil" class="h-full w-full object-cover {{ $user->profile_photo_url ? '' : 'hidden' }}" onerror="this.classList.add('hidden'); document.getElementById('member-photo-placeholder').classList.remove('hidden');" />
                <div id="member-photo-placeholder" class="flex h-full w-full items-center justify-center bg-blue-600 text-xl font-bold text-white {{ $user->profile_photo_url ? 'hidden' : '' }}">
                  {{ $user->initial }}
                </div>
              </div>

              <div class="flex-1 space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                  <label for="member_profile_photo" class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-blue-600 focus-within:ring-2 focus-within:ring-blue-600 focus-within:ring-offset-2">
                    <x-icon name="camera" class="h-4 w-4" />
                    <span>Pilih Foto</span>
                    <input type="file" id="member_profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="sr-only" />
                  </label>

                  <button type="button" id="member-cancel-photo" class="hidden inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50">
                    Batalkan Pilihan
                  </button>

                  @if ($user->profile_photo_path)
                    <label class="inline-flex items-center gap-1.5 cursor-pointer ml-1 text-xs text-rose-600 font-medium hover:text-rose-700">
                      <input type="checkbox" name="remove_profile_photo" id="member_remove_photo" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500" />
                      <x-icon name="trash" class="h-3.5 w-3.5" />
                      <span>Hapus Foto</span>
                    </label>
                  @endif
                </div>

                <p class="text-[11px] text-slate-400">
                  Format JPG, PNG, atau WebP. Maksimal 2 MB.
                </p>

                @if ($errors->updateProfile->has('profile_photo'))
                  <p class="text-xs text-rose-600 font-medium">{{ $errors->updateProfile->first('profile_photo') }}</p>
                @endif
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label for="member_student_number_display" class="block text-xs font-semibold text-slate-700 mb-1.5">NIM Mahasiswa</label>
              <input type="text" id="member_student_number_display" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-xs sm:text-sm text-slate-600 cursor-not-allowed" value="{{ $member->student_number ?? '—' }}" readonly disabled />
              <p class="text-[11px] text-slate-400 mt-1">NIM dan nomor anggota hanya dapat diubah oleh administrator perpustakaan.</p>
            </div>

            <div>
              <label for="member_membership_number_display" class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Anggota</label>
              <input type="text" id="member_membership_number_display" class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-xs sm:text-sm text-slate-600 cursor-not-allowed" value="{{ $member->membership_number ?? '—' }}" readonly disabled />
              <p class="text-[11px] text-slate-400 mt-1">Identitas keanggotaan resmi perpustakaan.</p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label for="member_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
              <input type="text" id="member_name" name="name" value="{{ old('name', $user->name) }}" class="w-full rounded-xl border {{ $errors->updateProfile->has('name') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" required />
              @if ($errors->updateProfile->has('name'))
                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updateProfile->first('name') }}</p>
              @endif
            </div>

            <div>
              <label for="member_email" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email <span class="text-rose-500">*</span></label>
              <input type="email" id="member_email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-xl border {{ $errors->updateProfile->has('email') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" required />
              @if ($errors->updateProfile->has('email'))
                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updateProfile->first('email') }}</p>
              @endif
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label for="member_study_program" class="block text-xs font-semibold text-slate-700 mb-1.5">Program Studi</label>
              <input type="text" id="member_study_program" name="study_program" value="{{ old('study_program', $member->study_program ?? '') }}" placeholder="Contoh: S1 Informatika" class="w-full rounded-xl border {{ $errors->updateProfile->has('study_program') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" />
              @if ($errors->updateProfile->has('study_program'))
                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updateProfile->first('study_program') }}</p>
              @endif
            </div>

            <div>
              <label for="member_phone_number" class="block text-xs font-semibold text-slate-700 mb-1.5">Nomor Telepon</label>
              <input type="text" id="member_phone_number" name="phone_number" value="{{ old('phone_number', $member->phone_number ?? '') }}" placeholder="Contoh: 081234567890" class="w-full rounded-xl border {{ $errors->updateProfile->has('phone_number') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" />
              @if ($errors->updateProfile->has('phone_number'))
                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updateProfile->first('phone_number') }}</p>
              @endif
            </div>
          </div>

          <div>
            <label for="member_address" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Domisili</label>
            <textarea id="member_address" name="address" rows="3" placeholder="Masukkan alamat domisili atau tempat tinggal" class="w-full rounded-xl border {{ $errors->updateProfile->has('address') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white p-3 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20">{{ old('address', $member->address ?? '') }}</textarea>
            @if ($errors->updateProfile->has('address'))
              <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updateProfile->first('address') }}</p>
            @endif
          </div>

          <div class="flex justify-end pt-3 border-t border-slate-100">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
              <x-icon name="save" class="h-4 w-4" />
              <span>Simpan Profil</span>
            </button>
          </div>
        </form>
      </div>

      <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 mb-5">Ubah Kata Sandi</h2>

        @if (session('password_success'))
          <div role="alert" class="mb-5 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900 shadow-xs">
            <div class="flex items-start gap-2.5">
              <x-icon name="check-circle" class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" />
              <div class="text-xs sm:text-sm font-medium">{{ session('password_success') }}</div>
            </div>
            <button type="button" data-dismiss="alert" aria-label="Tutup notifikasi" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-emerald-600 hover:bg-emerald-100">
              <x-icon name="x-mark" class="h-4 w-4" />
            </button>
          </div>
        @endif

        <form method="POST" action="{{ route('member.profile.password') }}" class="space-y-4">
          @csrf
          @method('PUT')

          <div>
            <label for="member_current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Saat Ini <span class="text-rose-500">*</span></label>
            <input type="password" id="member_current_password" name="current_password" autocomplete="current-password" placeholder="Masukkan kata sandi lama Anda" class="w-full rounded-xl border {{ $errors->updatePassword->has('current_password') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" required />
            @if ($errors->updatePassword->has('current_password'))
              <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updatePassword->first('current_password') }}</p>
            @endif
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label for="member_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi Baru <span class="text-rose-500">*</span></label>
              <input type="password" id="member_password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" class="w-full rounded-xl border {{ $errors->updatePassword->has('password') ? 'border-rose-500 ring-1 ring-rose-500' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" required />
              @if ($errors->updatePassword->has('password'))
                <p class="text-xs text-rose-600 font-medium mt-1">{{ $errors->updatePassword->first('password') }}</p>
              @endif
            </div>

            <div>
              <label for="member_password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Ulangi Kata Sandi Baru <span class="text-rose-500">*</span></label>
              <input type="password" id="member_password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi kata sandi baru" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20" required />
            </div>
          </div>

          <div class="flex justify-end pt-3 border-t border-slate-100">
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
              <x-icon name="key" class="h-4 w-4" />
              <span>Ubah Password</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  (function() {
    const fileInput = document.getElementById('member_profile_photo');
    const previewImg = document.getElementById('member-photo-preview');
    const placeholder = document.getElementById('member-photo-placeholder');
    const cancelBtn = document.getElementById('member-cancel-photo');
    const removeCheckbox = document.getElementById('member_remove_photo');
    const initialUrl = "{{ $user->profile_photo_url ?? '' }}";
    let objectUrl = null;

    if (fileInput) {
      fileInput.addEventListener('change', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }

        if (this.files && this.files[0]) {
          objectUrl = URL.createObjectURL(this.files[0]);
          previewImg.src = objectUrl;
          previewImg.classList.remove('hidden');
          placeholder.classList.add('hidden');
          cancelBtn.classList.remove('hidden');
          if (removeCheckbox) {
            removeCheckbox.checked = false;
          }
        }
      });

      cancelBtn.addEventListener('click', function() {
        if (objectUrl) {
          URL.revokeObjectURL(objectUrl);
          objectUrl = null;
        }
        fileInput.value = '';
        cancelBtn.classList.add('hidden');
        if (initialUrl && (!removeCheckbox || !removeCheckbox.checked)) {
          previewImg.src = initialUrl;
          previewImg.classList.remove('hidden');
          placeholder.classList.add('hidden');
        } else {
          previewImg.src = '';
          previewImg.classList.add('hidden');
          placeholder.classList.remove('hidden');
        }
      });

      if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function() {
          if (this.checked) {
            if (objectUrl) {
              URL.revokeObjectURL(objectUrl);
              objectUrl = null;
            }
            fileInput.value = '';
            cancelBtn.classList.add('hidden');
            previewImg.classList.add('hidden');
            placeholder.classList.remove('hidden');
          } else {
            if (initialUrl) {
              previewImg.src = initialUrl;
              previewImg.classList.remove('hidden');
              placeholder.classList.add('hidden');
            }
          }
        });
      }
    }
  })();
</script>
@endpush

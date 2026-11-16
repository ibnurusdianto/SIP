<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('member.dashboard');
        }

        return view('portals.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->getAuthPassword())) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau password yang Anda masukkan salah.',
                ]);
        }

        if ($user->is_active === false) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun Anda dinonaktifkan. Silakan hubungi admin perpustakaan.',
                ]);
        }

        if ($user->role === 'member') {
            $member = Member::withTrashed()->where('user_id', $user->id)->first();
            if ($member && $member->trashed()) {
                RateLimiter::hit($throttleKey, 60);

                return back()
                    ->withInput($request->only('email'))
                    ->withErrors([
                        'email' => 'Akun Anda telah diarsipkan. Silakan hubungi admin perpustakaan.',
                    ]);
            }
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        if ($user->role === 'admin') {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->role === 'member') {
            return redirect()->intended(route('member.dashboard'));
        }

        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->withErrors([
            'email' => 'Peran akun tidak dikenali.',
        ]);
    }

    public function showDaftarForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('member.dashboard');
        }

        return view('portals.daftar');
    }

    public function daftar(Request $request, ProfilePhotoService $photoService): RedirectResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'student_number' => ['required', 'string', 'max:50'],
            'study_program' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'profile_photo' => [
                'nullable',
                'file',
                'image',
                'mimes:jpeg,png,webp',
                'max:2048',
                'dimensions:max_width=4096,max_height=4096',
            ],
        ];

        if (Schema::hasTable('members')) {
            $rules['student_number'][] = 'unique:members,student_number';
            $rules['student_number'][] = 'unique:members,membership_number';
        }

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'student_number.required' => 'Nomor Induk Mahasiswa (NIM) wajib diisi.',
            'student_number.unique' => 'NIM atau nomor keanggotaan tersebut sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sesuai.',
        ], $photoService->validationMessages());

        $validated = $request->validate($rules, $messages);

        $storedPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $storedPhotoPath = $photoService->storePhoto($request->file('profile_photo'));
        }

        try {
            DB::transaction(function () use ($validated, $request, $storedPhotoPath): void {
                $hashedPassword = Hash::make($validated['password']);

                $userData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $hashedPassword,
                    'password_hash' => $hashedPassword,
                    'role' => 'member',
                    'is_active' => true,
                ];

                if (! Schema::hasColumn('users', 'password_hash')) {
                    unset($userData['password_hash']);
                }

                if (! Schema::hasColumn('users', 'role')) {
                    unset($userData['role']);
                }

                if (! Schema::hasColumn('users', 'is_active')) {
                    unset($userData['is_active']);
                }

                if ($storedPhotoPath && Schema::hasColumn('users', 'profile_photo_path')) {
                    $userData['profile_photo_path'] = $storedPhotoPath;
                }

                $user = User::create($userData);

                if (Schema::hasTable('members')) {
                    $membershipNumber = $validated['student_number'];

                    Member::create([
                        'user_id' => $user->id,
                        'membership_number' => $membershipNumber,
                        'student_number' => $validated['student_number'],
                        'study_program' => $validated['study_program'] ?? null,
                        'phone_number' => $request->input('phone_number'),
                        'address' => $request->input('address'),
                        'joined_on' => Carbon::now()->toDateString(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            if ($storedPhotoPath) {
                $photoService->deleteFileSafely($storedPhotoPath);
            }

            throw $e;
        }

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Silakan masuk menggunakan akun baru Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}

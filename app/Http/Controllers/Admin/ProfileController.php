<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request, ProfilePhotoService $photoService): RedirectResponse
    {
        $user = $request->user();

        if ($request->hasFile('profile_photo') && $request->boolean('remove_profile_photo')) {
            return back()->withInput()->withErrors([
                'profile_photo' => 'Tidak dapat mengunggah foto baru dan memilih hapus foto secara bersamaan.',
            ], 'updateProfile');
        }

        $rules = array_merge([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ], $photoService->validationRules());

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ], $photoService->validationMessages());

        $validated = $request->validateWithBag('updateProfile', $rules, $messages);

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if ($request->has('phone_number') && Schema::hasColumn('users', 'phone_number')) {
            $updates['phone_number'] = $validated['phone_number'] ?? null;
        }

        if ($request->has('address') && Schema::hasColumn('users', 'address')) {
            $updates['address'] = $validated['address'] ?? null;
        }

        $user->update($updates);

        if ($request->boolean('remove_profile_photo')) {
            $photoService->deletePhoto($user);
        } elseif ($request->hasFile('profile_photo')) {
            $photoService->updatePhoto($user, $request->file('profile_photo'));
        }

        return redirect()->route('admin.profile.edit')->with('profile_success', 'Informasi profil admin berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $hashed = Hash::make($validated['password']);

        $user->update([
            'password' => $hashed,
            'password_hash' => $hashed,
        ]);

        return redirect()->route('admin.profile.edit')->with('password_success', 'Kata sandi berhasil diubah.');
    }
}

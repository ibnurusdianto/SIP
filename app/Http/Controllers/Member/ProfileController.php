<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $member = Member::where('user_id', $user->id)->first();

        return view('member.profile.edit', compact('user', 'member'));
    }

    public function update(Request $request, ProfilePhotoService $photoService): RedirectResponse
    {
        $user = $request->user();
        $member = Member::where('user_id', $user->id)->first();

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
            'study_program' => ['nullable', 'string', 'max:150'],
        ], $photoService->validationRules());

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'study_program.max' => 'Program studi maksimal 150 karakter.',
        ], $photoService->validationMessages());

        $validated = $request->validateWithBag('updateProfile', $rules, $messages);

        DB::transaction(function () use ($user, $member, $validated): void {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            if ($member) {
                $member->update([
                    'phone_number' => $validated['phone_number'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'study_program' => $validated['study_program'] ?? null,
                ]);
            } else {
                Member::create([
                    'user_id' => $user->id,
                    'membership_number' => 'M-'.str_pad((string) $user->id, 5, '0', STR_PAD_LEFT),
                    'student_number' => 'NIM-'.$user->id,
                    'phone_number' => $validated['phone_number'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'study_program' => $validated['study_program'] ?? null,
                    'joined_on' => now()->toDateString(),
                ]);
            }
        });

        if ($request->boolean('remove_profile_photo')) {
            $photoService->deletePhoto($user);
        } elseif ($request->hasFile('profile_photo')) {
            $photoService->updatePhoto($user, $request->file('profile_photo'));
        }

        return redirect()->route('member.profile.edit')->with('profile_success', 'Profil Anda berhasil diperbarui.');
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

        return redirect()->route('member.profile.edit')->with('password_success', 'Kata sandi Anda berhasil diperbarui.');
    }
}

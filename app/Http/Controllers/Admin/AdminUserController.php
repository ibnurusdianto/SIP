<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class AdminUserController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = User::where('role', 'admin');

        if (! empty($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $admins = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $admins)) {
            return $redirect;
        }

        return view('admin.admins.index', compact('admins'));
    }

    public function create(): View
    {
        return view('admin.admins.create');
    }

    public function store(Request $request, ProfilePhotoService $photoService): RedirectResponse
    {
        $rules = array_merge([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ], $photoService->validationRules());

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'is_active.boolean' => 'Status akun harus berupa nilai boolean.',
        ], $photoService->validationMessages());

        $validated = $request->validate($rules, $messages);

        $storedPhoto = null;
        if ($request->hasFile('profile_photo')) {
            $storedPhoto = $photoService->storePhoto($request->file('profile_photo'));
        }

        try {
            DB::transaction(function () use ($validated, $request, $storedPhoto): void {
                $hashed = Hash::make($validated['password']);

                $userData = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $hashed,
                    'password_hash' => $hashed,
                    'role' => 'admin',
                    'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                ];

                if (! Schema::hasColumn('users', 'password_hash')) {
                    unset($userData['password_hash']);
                }

                if ($storedPhoto && Schema::hasColumn('users', 'profile_photo_path')) {
                    $userData['profile_photo_path'] = $storedPhoto;
                }

                if (Schema::hasColumn('users', 'phone_number')) {
                    $userData['phone_number'] = $validated['phone_number'] ?? null;
                }

                if (Schema::hasColumn('users', 'address')) {
                    $userData['address'] = $validated['address'] ?? null;
                }

                User::create($userData);
            });
        } catch (Throwable $e) {
            if ($storedPhoto) {
                $photoService->deleteFileSafely($storedPhoto);
            }

            throw $e;
        }

        return redirect()->route('admin.admins.index')->with('success', 'Admin berhasil ditambahkan.');
    }

    public function show(User $admin): View
    {
        $this->ensureIsAdmin($admin);

        return view('admin.admins.show', compact('admin'));
    }

    public function edit(User $admin): View
    {
        $this->ensureIsAdmin($admin);

        return view('admin.admins.edit', compact('admin'));
    }

    public function update(Request $request, User $admin, ProfilePhotoService $photoService): RedirectResponse
    {
        $this->ensureIsAdmin($admin);

        if ($request->hasFile('profile_photo') && $request->boolean('remove_profile_photo')) {
            return back()->withInput()->withErrors([
                'profile_photo' => 'Tidak dapat mengunggah foto baru dan memilih hapus foto secara bersamaan.',
            ]);
        }

        $rules = array_merge([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users', 'email')->ignore($admin->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ], $photoService->validationRules());

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',
            'is_active.boolean' => 'Status akun harus berupa nilai boolean.',
        ], $photoService->validationMessages());

        $validated = $request->validate($rules, $messages);

        $isSelf = (int) $admin->id === (int) $request->user()->id;
        $requestedStatus = $request->has('is_active') ? $request->boolean('is_active') : false;

        if ($isSelf && ! $requestedStatus) {
            return back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        try {
            DB::transaction(function () use ($admin, $validated, $requestedStatus, $isSelf, $request, $photoService): void {
                if ($admin->is_active && ! $requestedStatus && ! $isSelf) {
                    $activeCount = User::where('role', 'admin')
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->count();

                    if ($activeCount <= 1) {
                        throw new RuntimeException('Admin aktif terakhir tidak dapat dinonaktifkan.');
                    }
                }

                $updates = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ];

                if (! $isSelf) {
                    $updates['is_active'] = $requestedStatus;
                } else {
                    $updates['is_active'] = true;
                }

                if (Schema::hasColumn('users', 'phone_number')) {
                    $updates['phone_number'] = $validated['phone_number'] ?? null;
                }

                if (Schema::hasColumn('users', 'address')) {
                    $updates['address'] = $validated['address'] ?? null;
                }

                $admin->update($updates);

                if ($request->boolean('remove_profile_photo')) {
                    $photoService->deletePhoto($admin);
                } elseif ($request->hasFile('profile_photo')) {
                    $photoService->updatePhoto($admin, $request->file('profile_photo'));
                }

                if (! $updates['is_active'] && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $admin->id)->delete();
                }
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.admins.index')->with('success', "Data admin {$admin->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $admin): RedirectResponse
    {
        $this->ensureIsAdmin($admin);

        if ((int) $admin->id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $nextStatus = ! $admin->is_active;

        try {
            DB::transaction(function () use ($admin, $nextStatus): void {
                if (! $nextStatus && $admin->is_active) {
                    $activeCount = User::where('role', 'admin')
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->count();

                    if ($activeCount <= 1) {
                        throw new RuntimeException('Admin aktif terakhir tidak dapat dinonaktifkan.');
                    }
                }

                $admin->update(['is_active' => $nextStatus]);

                if (! $nextStatus && Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $admin->id)->delete();
                }
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $statusText = $nextStatus ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun admin {$admin->name} berhasil {$statusText}.");
    }

    public function destroy(Request $request, User $admin, ProfilePhotoService $photoService): RedirectResponse
    {
        $this->ensureIsAdmin($admin);

        if ((int) $admin->id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus atau mengarsipkan akun Anda sendiri.');
        }

        $hasHistory = false;
        if (Schema::hasTable('loan_items')) {
            $hasHistory = DB::table('loan_items')
                ->where('processed_by', $admin->id)
                ->orWhere('received_by', $admin->id)
                ->exists();
        }

        try {
            $isArchived = false;

            DB::transaction(function () use ($admin, $hasHistory, $photoService, &$isArchived): void {
                if ($admin->is_active) {
                    $activeCount = User::where('role', 'admin')
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->count();

                    if ($activeCount <= 1) {
                        throw new RuntimeException('Admin aktif terakhir tidak dapat dihapus atau dinonaktifkan.');
                    }
                }

                if ($hasHistory) {
                    $admin->update(['is_active' => false]);
                    $isArchived = true;
                } else {
                    if (Schema::hasTable('notifications')) {
                        DB::table('notifications')->where('user_id', $admin->id)->delete();
                    }

                    $photoService->deletePhoto($admin);
                    $admin->delete();
                }

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $admin->id)->delete();
                }
            });

            if ($isArchived) {
                return redirect()->route('admin.admins.index')->with('success', 'Admin memiliki riwayat transaksi peminjaman, sehingga akun telah dinonaktifkan secara aman.');
            }

            return redirect()->route('admin.admins.index')->with('success', 'Data admin berhasil dihapus.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    private function ensureIsAdmin(User $user): void
    {
        if ($user->role !== 'admin') {
            abort(404);
        }
    }
}

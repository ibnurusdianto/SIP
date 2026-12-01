<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use App\Services\ProfilePhotoService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Throwable;

class MemberController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Member::with('user')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('loan_items.status', 'borrowed');
            }]);

        if (! empty($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('student_number', 'like', "%{$search}%")
                    ->orWhere('membership_number', 'like', "%{$search}%")
                    ->orWhere('study_program', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($status === 'active') {
            $query->whereHas('user', fn ($uq) => $uq->where('is_active', true));
        } elseif ($status === 'inactive') {
            $query->whereHas('user', fn ($uq) => $uq->where('is_active', false));
        }

        $members = $query->latest('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $members)) {
            return $redirect;
        }

        $archivedCount = Member::onlyTrashed()->count();

        return view('admin.members.index', compact('members', 'archivedCount'));
    }

    public function archiveIndex(Request $request): View|RedirectResponse
    {
        $search = $request->input('search');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Member::onlyTrashed()
            ->with('user')
            ->withCount(['loanItems as active_loans_count' => function ($q): void {
                $q->where('loan_items.status', 'borrowed');
            }]);

        if (! empty($search)) {
            $query->where(function ($q) use ($search): void {
                $q->where('student_number', 'like', "%{$search}%")
                    ->orWhere('membership_number', 'like', "%{$search}%")
                    ->orWhere('study_program', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $members = $query->orderByDesc('deleted_at')->orderByDesc('id')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $members)) {
            return $redirect;
        }

        $activeCount = Member::count();

        return view('admin.members.archive', compact('members', 'activeCount'));
    }

    public function create(): View
    {
        return view('admin.members.create');
    }

    public function store(Request $request, ProfilePhotoService $photoService): RedirectResponse
    {
        $rules = array_merge([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'student_number' => ['required', 'string', 'max:50', 'unique:members,student_number'],
            'membership_number' => ['nullable', 'string', 'max:50', 'unique:members,membership_number'],
            'study_program' => ['nullable', 'string', 'max:150'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ], $photoService->validationRules());

        if (Schema::hasTable('members')) {
            $rules['student_number'][] = 'unique:members,membership_number';
            $rules['membership_number'][] = 'unique:members,student_number';
        }

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'student_number.required' => 'NIM mahasiswa wajib diisi.',
            'student_number.unique' => 'NIM mahasiswa sudah terdaftar.',
            'membership_number.unique' => 'Nomor anggota sudah terdaftar.',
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
                    'role' => 'member',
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

                $user = User::create($userData);

                Member::create([
                    'user_id' => $user->id,
                    'membership_number' => ! empty($validated['membership_number']) ? $validated['membership_number'] : $validated['student_number'],
                    'student_number' => $validated['student_number'],
                    'study_program' => $validated['study_program'] ?? null,
                    'phone_number' => $validated['phone_number'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'joined_on' => Carbon::now()->toDateString(),
                ]);
            });
        } catch (Throwable $e) {
            if ($storedPhoto) {
                $photoService->deleteFileSafely($storedPhoto);
            }

            throw $e;
        }

        return redirect()->route('admin.anggota.index')->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function show(Request $request, Member $anggota): View|RedirectResponse
    {
        $this->ensureIsMember($anggota);

        $anggota->load('user');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $loanItems = LoanItem::with(['book', 'loan', 'fine'])
            ->whereHas('loan', fn ($q) => $q->where('member_id', $anggota->id))
            ->latest('id')
            ->paginate($perPage, ['*'], 'loans_page')
            ->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $loanItems, 'loans_page')) {
            return $redirect;
        }

        return view('admin.members.show', [
            'member' => $anggota,
            'loanItems' => $loanItems,
        ]);
    }

    public function edit(Member $anggota): View|RedirectResponse
    {
        $this->ensureIsMember($anggota);

        if ($anggota->trashed()) {
            return redirect()->route('admin.anggota.archive-index')->with('error', 'Anggota yang diarsipkan tidak dapat diubah sebelum dipulihkan.');
        }

        $anggota->load('user');

        return view('admin.members.edit', ['member' => $anggota]);
    }

    public function update(Request $request, Member $anggota, ProfilePhotoService $photoService): RedirectResponse
    {
        $this->ensureIsMember($anggota);

        if ($anggota->trashed()) {
            return redirect()->route('admin.anggota.archive-index')->with('error', 'Anggota yang diarsipkan tidak dapat diubah sebelum dipulihkan.');
        }

        if ($request->hasFile('profile_photo') && $request->boolean('remove_profile_photo')) {
            return back()->withInput()->withErrors([
                'profile_photo' => 'Tidak dapat mengunggah foto baru dan memilih hapus foto secara bersamaan.',
            ]);
        }

        $user = $anggota->user;

        $rules = array_merge([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'student_number' => ['required', 'string', 'max:50', Rule::unique('members', 'student_number')->ignore($anggota->id)],
            'membership_number' => ['required', 'string', 'max:50', Rule::unique('members', 'membership_number')->ignore($anggota->id)],
            'study_program' => ['nullable', 'string', 'max:150'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ], $photoService->validationRules());

        $messages = array_merge([
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar pada pengguna lain.',
            'student_number.required' => 'NIM mahasiswa wajib diisi.',
            'student_number.unique' => 'NIM mahasiswa sudah terdaftar.',
            'membership_number.required' => 'Nomor anggota wajib diisi.',
            'membership_number.unique' => 'Nomor anggota sudah terdaftar.',
            'phone_number.max' => 'Nomor telepon maksimal 30 karakter.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'is_active.boolean' => 'Status akun harus berupa nilai boolean.',
        ], $photoService->validationMessages());

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($user, $anggota, $validated, $request): void {
            $userUpdates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (Schema::hasColumn('users', 'phone_number')) {
                $userUpdates['phone_number'] = $validated['phone_number'] ?? null;
            }

            if (Schema::hasColumn('users', 'address')) {
                $userUpdates['address'] = $validated['address'] ?? null;
            }

            if ($request->has('is_active')) {
                $userUpdates['is_active'] = $request->boolean('is_active');
            }

            if (! empty($validated['password'])) {
                $hashed = Hash::make($validated['password']);
                $userUpdates['password'] = $hashed;
                $userUpdates['password_hash'] = $hashed;
            }

            $user->update($userUpdates);

            if (! $user->is_active && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $anggota->update([
                'membership_number' => $validated['membership_number'],
                'student_number' => $validated['student_number'],
                'study_program' => $validated['study_program'] ?? null,
                'phone_number' => $validated['phone_number'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        if ($request->boolean('remove_profile_photo')) {
            $photoService->deletePhoto($user);
        } elseif ($request->hasFile('profile_photo')) {
            $photoService->updatePhoto($user, $request->file('profile_photo'));
        }

        $statusText = $user->fresh()->is_active ? 'aktif' : 'nonaktif';

        return redirect()->route('admin.anggota.index')->with('success', "Data anggota {$user->name} berhasil diperbarui (status akun: {$statusText}).");
    }

    public function deactivate(Member $anggota): RedirectResponse
    {
        $this->ensureIsMember($anggota);

        if ($anggota->trashed()) {
            return back()->with('error', 'Anggota yang diarsipkan sudah dalam keadaan nonaktif.');
        }

        $user = $anggota->user;
        if (! $user->is_active) {
            return back()->with('info', 'Akun anggota sudah nonaktif.');
        }

        $user->update(['is_active' => false]);

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with('success', 'Akun anggota berhasil dinonaktifkan.');
    }

    public function activate(Member $anggota): RedirectResponse
    {
        $this->ensureIsMember($anggota);

        if ($anggota->trashed()) {
            return back()->with('error', 'Anggota yang diarsipkan harus dipulihkan terlebih dahulu sebelum diaktifkan.');
        }

        $user = $anggota->user;
        if ($user->is_active) {
            return back()->with('info', 'Akun anggota sudah aktif.');
        }

        $user->update(['is_active' => true]);

        return back()->with('success', 'Akun anggota berhasil diaktifkan.');
    }

    public function toggleStatus(Member $anggota): RedirectResponse
    {
        $this->ensureIsMember($anggota);

        if ($anggota->trashed()) {
            return back()->with('error', 'Anggota yang diarsipkan harus dipulihkan terlebih dahulu sebelum statusnya diubah.');
        }

        if ($anggota->user->is_active) {
            return $this->deactivate($anggota);
        }

        return $this->activate($anggota);
    }

    public function archive(int|string|Member $anggota): RedirectResponse
    {
        $member = $anggota instanceof Member ? $anggota : Member::withTrashed()->findOrFail($anggota);
        $this->ensureIsMember($member);

        if ($member->trashed()) {
            return redirect()->route('admin.anggota.archive-index')->with('info', 'Anggota sudah berada dalam arsip.');
        }

        return DB::transaction(function () use ($member): RedirectResponse {
            $lockedMember = Member::withTrashed()
                ->where('id', $member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedUser = User::where('id', $lockedMember->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $activeLoansCount = LoanItem::join('loans', 'loans.id', '=', 'loan_items.loan_id')
                ->where('loans.member_id', $lockedMember->id)
                ->where('loan_items.status', 'borrowed')
                ->count();

            if ($activeLoansCount > 0) {
                return back()->with('error', "Anggota tidak dapat diarsipkan karena masih memiliki {$activeLoansCount} peminjaman aktif. Selesaikan peminjaman terlebih dahulu.");
            }

            $lockedMember->delete();
            $lockedUser->update(['is_active' => false]);

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $lockedUser->id)->delete();
            }

            return redirect()->route('admin.anggota.index')->with('success', 'Anggota berhasil diarsipkan.');
        });
    }

    public function restore(int|string $id): RedirectResponse
    {
        $member = Member::withTrashed()->with('user')->findOrFail($id);
        $this->ensureIsMember($member);

        if (! $member->trashed()) {
            return back()->with('info', 'Anggota tidak sedang dalam arsip.');
        }

        $emailConflict = User::where('email', $member->user->email)
            ->where('id', '!=', $member->user_id)
            ->exists();
        if ($emailConflict) {
            return back()->with('error', "Gagal memulihkan: Alamat email {$member->user->email} sudah terdaftar pada pengguna lain.");
        }

        $nimConflict = Member::where(function ($q) use ($member): void {
            $q->where('student_number', $member->student_number)
                ->orWhere('membership_number', $member->membership_number);
        })
            ->where('id', '!=', $member->id)
            ->exists();
        if ($nimConflict) {
            return back()->with('error', "Gagal memulihkan: NIM atau nomor anggota {$member->student_number} sudah terdaftar pada anggota aktif lain.");
        }

        DB::transaction(function () use ($member): void {
            $member->restore();
            $member->user->update(['is_active' => false]);
        });

        return redirect()->route('admin.anggota.index')->with('success', "Anggota {$member->user->name} berhasil dipulihkan ke daftar utama dalam status nonaktif.");
    }

    public function destroy(Member $anggota): RedirectResponse
    {
        return $this->archive($anggota);
    }

    private function ensureIsMember(Member $member): void
    {
        if (! $member->user || $member->user->role !== 'member') {
            abort(404);
        }
    }
}

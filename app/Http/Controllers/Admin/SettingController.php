<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    /**
     * Daftar zona waktu operasional yang umum digunakan.
     *
     * @return array<string, string>
     */
    private function availableTimezones(): array
    {
        return [
            'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
            'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
            'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
            'UTC' => 'UTC (Waktu Universal Terkoordinasi)',
        ];
    }

    public function edit(): View
    {
        $settings = $this->lendingService->getSettings();
        $timezones = $this->availableTimezones();

        if (! array_key_exists($settings->timezone, $timezones) && ! empty($settings->timezone)) {
            $timezones[$settings->timezone] = $settings->timezone;
        }

        return view('admin.settings.edit', compact('settings', 'timezones'));
    }

    public function update(Request $request): RedirectResponse
    {
        $allowedTimezones = array_keys($this->availableTimezones());

        $validated = $request->validate([
            'loan_duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_active_loans' => ['required', 'integer', 'min:1', 'max:50'],
            'daily_fine_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
            'timezone' => ['required', 'string', Rule::in($allowedTimezones)],
        ], [
            'loan_duration_days.required' => 'Durasi peminjaman wajib diisi.',
            'loan_duration_days.integer' => 'Durasi peminjaman harus berupa angka bulat.',
            'loan_duration_days.min' => 'Durasi peminjaman minimal 1 hari.',
            'loan_duration_days.max' => 'Durasi peminjaman maksimal 365 hari.',
            'max_active_loans.required' => 'Batas maksimum pinjaman aktif wajib diisi.',
            'max_active_loans.integer' => 'Batas maksimum pinjaman aktif harus berupa angka bulat.',
            'max_active_loans.min' => 'Batas maksimum pinjaman aktif minimal 1 buku.',
            'max_active_loans.max' => 'Batas maksimum pinjaman aktif maksimal 50 buku.',
            'daily_fine_rate.required' => 'Tarif denda harian wajib diisi.',
            'daily_fine_rate.integer' => 'Tarif denda harian harus berupa angka bulat (Rupiah).',
            'daily_fine_rate.min' => 'Tarif denda harian tidak boleh negatif.',
            'daily_fine_rate.max' => 'Tarif denda harian maksimal Rp 1.000.000.',
            'timezone.required' => 'Zona waktu perpustakaan wajib dipilih.',
            'timezone.in' => 'Zona waktu yang dipilih tidak valid.',
        ]);

        $settings = $this->lendingService->getSettings();
        $settings->update($validated);

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan peminjaman dan denda berhasil diperbarui.');
    }
}

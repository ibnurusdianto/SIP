<?php

namespace App\Http\Requests\Admin;

use App\Services\LendingService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berwenang membuat data buku baru.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && $user->is_active;
    }

    /**
     * Aturan validasi input pembuatan buku (tanpa book_code karena dibuat otomatis).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return static::bookRules();
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia untuk data buku.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return static::bookMessages();
    }

    /**
     * Aturan validasi bersama untuk tambah dan ubah data buku.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public static function bookRules(?int $ignoreBookId = null): array
    {
        $currentYear = (int) app(LendingService::class)->getNow()->year;
        $isbnUniqueRule = Rule::unique('books', 'isbn');

        if ($ignoreBookId !== null) {
            $isbnUniqueRule->ignore($ignoreBookId);
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'author_name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'isbn' => ['nullable', 'string', 'max:30', $isbnUniqueRule],
            'publisher' => ['nullable', 'string', 'max:200'],
            'publication_year' => ['nullable', 'integer', 'min:1800', "max:{$currentYear}"],
            'shelf_location' => ['nullable', 'string', 'max:100'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_cover_image' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Pesan validasi bersama untuk tambah dan ubah data buku.
     *
     * @return array<string, string>
     */
    public static function bookMessages(): array
    {
        return [
            'title.required' => 'Judul buku wajib diisi.',
            'author_name.required' => 'Nama penulis wajib diisi.',
            'isbn.unique' => 'ISBN sudah terdaftar pada buku lain.',
            'total_stock.required' => 'Stok total wajib diisi.',
            'total_stock.min' => 'Stok total tidak boleh bernilai negatif.',
            'publication_year.max' => 'Tahun terbit tidak boleh melebihi tahun saat ini.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid atau tidak ditemukan.',
            'cover_image.image' => 'File sampul harus berupa gambar valid (JPEG, PNG, WebP).',
            'cover_image.max' => 'Ukuran file sampul maksimal 2 MB.',
        ];
    }
}

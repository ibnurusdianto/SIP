<?php

namespace App\Http\Requests\Admin;

use App\Models\Book;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berwenang memperbarui data buku.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isAdmin() && $user->is_active;
    }

    /**
     * Aturan validasi input pembaruan buku (book_code tidak dapat diubah oleh pengguna).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $buku = $this->route('buku');
        $bukuId = $buku instanceof Book ? $buku->id : (int) $buku;

        return StoreBookRequest::bookRules($bukuId);
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia untuk pembaruan data buku.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return StoreBookRequest::bookMessages();
    }
}

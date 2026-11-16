<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class CategoryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $rawName = $request->input('name');
        $normalizedName = is_string($rawName) ? preg_replace('/\s+/', ' ', trim($rawName)) : $rawName;

        $request->merge(['name' => $normalizedName]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $categoryName = $validated['name'];

        $existing = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first();

        if ($existing) {
            return response()->json([
                'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
                'errors' => [
                    'name' => ['Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.'],
                ],
                'existing_category' => [
                    'id' => $existing->id,
                    'name' => $existing->name,
                ],
            ], 422);
        }

        try {
            $category = Category::create([
                'name' => $categoryName,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Kategori berhasil ditambahkan.',
                'data' => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
            ], 201);
        } catch (UniqueConstraintViolationException $e) {
            $existing = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first();

            return response()->json([
                'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
                'errors' => [
                    'name' => ['Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.'],
                ],
                'existing_category' => $existing ? [
                    'id' => $existing->id,
                    'name' => $existing->name,
                ] : null,
            ], 422);
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE')) {
                $existing = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first();

                return response()->json([
                    'message' => 'Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.',
                    'errors' => [
                        'name' => ['Kategori tersebut sudah tersedia. Silakan pilih kategori yang ada.'],
                    ],
                    'existing_category' => $existing ? [
                        'id' => $existing->id,
                        'name' => $existing->name,
                    ] : null,
                ], 422);
            }

            report($e);

            return response()->json([
                'message' => 'Terjadi kesalahan pada server saat menyimpan kategori.',
            ], 500);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Terjadi kesalahan pada server saat menyimpan kategori.',
            ], 500);
        }
    }
}

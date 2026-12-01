<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class CategoryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $search = $request->input('search');
        $perPage = $this->determinePerPage($request, 10, [10, 25, 50]);

        $query = Category::withCount(['books' => function ($q): void {
            $q->withTrashed();
        }]);

        if (! empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        $categories = $query->orderBy('name')->paginate($perPage)->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $categories)) {
            return $redirect;
        }

        return view('admin.categories.index', compact('categories'));
    }

    public function store(Request $request): JsonResponse|RedirectResponse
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
            if (! $request->expectsJson()) {
                return back()->withInput()->withErrors([
                    'name' => 'Kategori tersebut sudah tersedia.',
                ]);
            }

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

            if (! $request->expectsJson()) {
                return redirect()->route('admin.kategori.index')->with('success', "Kategori '{$category->name}' berhasil ditambahkan.");
            }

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

            if (! $request->expectsJson()) {
                return back()->withInput()->withErrors([
                    'name' => 'Kategori tersebut sudah tersedia.',
                ]);
            }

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

                if (! $request->expectsJson()) {
                    return back()->withInput()->withErrors([
                        'name' => 'Kategori tersebut sudah tersedia.',
                    ]);
                }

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

            if (! $request->expectsJson()) {
                return back()->with('error', 'Terjadi kesalahan pada server saat menyimpan kategori.');
            }

            return response()->json([
                'message' => 'Terjadi kesalahan pada server saat menyimpan kategori.',
            ], 500);
        } catch (Throwable $e) {
            report($e);

            if (! $request->expectsJson()) {
                return back()->with('error', 'Terjadi kesalahan pada server saat menyimpan kategori.');
            }

            return response()->json([
                'message' => 'Terjadi kesalahan pada server saat menyimpan kategori.',
            ], 500);
        }
    }

    public function update(Request $request, Category $category): RedirectResponse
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

        $duplicate = Category::whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])
            ->where('id', '!=', $category->id)
            ->exists();

        if ($duplicate) {
            return back()->withInput()->withErrors([
                'name' => 'Nama kategori tersebut sudah digunakan oleh kategori lain.',
            ]);
        }

        $category->update(['name' => $validated['name']]);

        return redirect()->route('admin.kategori.index')->with('success', "Kategori berhasil diperbarui menjadi '{$category->name}'.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $booksCount = $category->books()->withTrashed()->count();
        if ($booksCount > 0) {
            return back()->with('error', "Kategori '{$category->name}' tidak dapat dihapus karena masih digunakan oleh {$booksCount} buku.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.kategori.index')->with('success', "Kategori '{$name}' berhasil dihapus.");
    }
}

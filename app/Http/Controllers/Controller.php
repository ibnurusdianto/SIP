<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function determinePerPage(Request $request, int $default = 10, array $allowed = [10, 25, 50]): int
    {
        $perPage = (int) $request->input('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }

    protected function redirectIfPageOutOfBounds(Request $request, LengthAwarePaginator $paginator, string $pageName = 'page'): ?RedirectResponse
    {
        $requestedPage = (int) $request->input($pageName, 1);
        if ($requestedPage <= 1) {
            return null;
        }

        if ($paginator->total() === 0) {
            return redirect()->to($request->fullUrlWithQuery([$pageName => null]));
        }

        if ($paginator->currentPage() > $paginator->lastPage()) {
            return redirect()->to($request->fullUrlWithQuery([$pageName => $paginator->lastPage()]));
        }

        return null;
    }
}

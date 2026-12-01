<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\LendingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(protected LendingService $lendingService) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $perPage = $this->determinePerPage($request, 10, [10, 15, 25, 50]);

        $notifications = Notification::with('loanItem.book')
            ->forUser($user->id)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        if ($redirect = $this->redirectIfPageOutOfBounds($request, $notifications)) {
            return $redirect;
        }

        return view('member.notifications.index', compact('notifications'));
    }

    public function markAsRead(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        $notification = Notification::forUser($user->id)->findOrFail($id);
        $notification->markAsRead();

        return back()->with('success', 'Notifikasi telah ditandai sebagai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $user = $request->user();

        Notification::forUser($user->id)
            ->unread()
            ->update(['read_at' => $this->lendingService->getNow()]);

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }
}

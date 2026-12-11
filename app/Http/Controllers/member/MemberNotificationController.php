<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MemberNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $customer = Auth::guard('customer')->user();

        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $customer->notifications()->latest();

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $customer->unreadNotifications()->count();
        $totalCount = $customer->notifications()->count();

        return view('member.notifications', compact('customer', 'notifications', 'filter', 'unreadCount', 'totalCount'));
    }

    public function markRead(string $id): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        $notification = $customer->notifications()->whereKey($id)->firstOrFail();

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        $target = data_get($notification->data, 'url');
        $baseHost = parse_url(url('/'), PHP_URL_HOST);

        $isRelative = is_string($target)
            && str_starts_with($target, '/')
            && ! str_starts_with($target, '//');

        $isSameHost = is_string($target)
            && parse_url($target, PHP_URL_HOST) === $baseHost;

        if ($isRelative || $isSameHost) {
            return redirect()->to($target);
        }

        return redirect()->route('member.notifications');
    }

    public function markAllRead(): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        $customer->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->route('member.notifications')
            ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

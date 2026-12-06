<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\UserPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RefundProofController extends Controller
{
    public function __invoke(Request $request, Order $order)
    {
        $user = $request->user();

        abort_unless($user && $user->isAdmin(), 403);
        abort_unless($user->hasPermission(UserPermission::REFUNDS_VIEW), 403);

        $path = (string) $order->refund_proof;

        abort_if($path === '', 404);
        abort_unless(Str::startsWith($path, 'refund-proofs/') && ! Str::contains($path, '..'), 404);
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }
}

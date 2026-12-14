<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function markRead($id)
    {
        $guard = request()->routeIs('merchant.*') ? 'merchant' : 'user';
        $user = Auth::guard($guard)->user();
        $notification = $user->notifications()->findOrFail($id);
        $url = $notification->data['url'] ?? ($guard === 'merchant'
            ? route('merchant.products.index')
            : route('dashboard.home'));

        $notification->markAsRead();

        return redirect()->to($url);
    }
}

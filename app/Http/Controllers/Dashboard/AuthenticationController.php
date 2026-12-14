<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\users\login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticationController extends Controller
{
    public function loginView(){
        return view('Dashboard.login');
    }

    public function login(login $Request){
        $identifier = trim((string) $Request->username);
        $password = $Request->password;

        // Admins sign in with their username (or email) on the shared login page.
        if (Auth::guard('user')->attempt(['username' => $identifier, 'password' => $password])
            || Auth::guard('user')->attempt(['email' => $identifier, 'password' => $password])) {
            return redirect()->intended(route('dashboard.home'));
        }

        // Merchants sign in on the same page with their email.
        if (Auth::guard('merchant')->attempt(['email' => $identifier, 'password' => $password])) {
            $merchant = Auth::guard('merchant')->user();

            if (!$merchant->isActive()) {
                Auth::guard('merchant')->logout();

                return redirect(route('dashboard.adminlogin'))
                    ->with('error', trans('admin.Account is blocked'))
                    ->withInput($Request->only('username'));
            }

            return redirect(route('merchant.products.index'));
        }

        return redirect(route('dashboard.adminlogin'))
            ->with('error', trans('admin.username or password is wrong'))
            ->withInput($Request->only('username'));
    }

    public function logout(){
        Auth::guard('user')->logout();

        return redirect(route('dashboard.adminlogin'));
    }
}

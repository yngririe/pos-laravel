<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', ''); // never trim a password

        if ($username !== '' && Auth::attempt(['username' => $username, 'password' => $password])) {
            $user = Auth::user();

            // Disabled accounts / branches cannot sign in.
            if ($error = $user->signInError()) {
                Auth::logout();
                return back()->with('login_error', $error);
            }

            $request->session()->regenerate();

            return redirect()->route(match (true) {
                $user->isSuperadmin() => 'super.dashboard',
                $user->isOwner()      => 'owner.dashboard',
                default               => 'home',
            });
        }

        return back()->with('login_error', 'Invalid username or password.');
    }

    // GET on purpose: the existing navbar buttons log out with window.location.href.
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

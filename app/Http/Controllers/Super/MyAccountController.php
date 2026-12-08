<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Pos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** The superadmin's own name, email and password. */
class MyAccountController extends Controller
{
    public function show(Request $request)
    {
        return view('super.account', ['me' => $request->user()]);
    }

    public function update(Request $request)
    {
        $me = $request->user();

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:100'],
        ]);

        $me->update(['full_name' => trim($data['full_name']), 'email' => trim($data['email'])]);

        return back()->with('success_msg', 'Your details were saved.');
    }

    public function password(Request $request)
    {
        $me = $request->user();

        if (!Hash::check((string) $request->input('current_password', ''), $me->password)) {
            return back()->withErrors(['current_password' => 'Your current password is incorrect.']);
        }
        if ($error = Pos::passwordError((string) $request->input('password', ''), (string) $request->input('confirm_password', ''))) {
            return back()->withErrors(['password' => $error]);
        }

        $me->update(['password' => (string) $request->input('password')]);

        return back()->with('success_msg', 'Your password was changed.');
    }
}

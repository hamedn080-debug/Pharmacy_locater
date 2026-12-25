<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        // One message for a wrong password and a suspended account: say nothing about who is registered.
        if (! Auth::attempt([...$data, 'status' => 'active'], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('ui.login_failed')])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended($request->user()->homePath());
    }

    public function showRegister(): View
    {
        return view('auth.register', ['cities' => City::orderBy('id')->get()]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'account' => ['required', Rule::in(['customer', 'pharmacy_owner'])],     // never "admin"
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users'],
            'phone' => ['required', 'regex:/^\+?[0-9]{9,15}$/', 'unique:users'],
            'city_id' => ['required', 'exists:cities,id'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = new User($data);
        $user->role_id = Role::where('name', $data['account'])->value('id');
        $user->save();

        Auth::login($user->refresh());
        $request->session()->regenerate();

        return redirect($user->homePath());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

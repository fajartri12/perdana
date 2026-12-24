<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Session::has('USERNAME')) {
            return redirect()->route('penjualan.index');
        }

        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $rules = [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];

        if (config('services.turnstile.enabled')) {
            $rules['cf-turnstile-response'] = ['required', new Turnstile];
        }

        $request->validate($rules, [
            'cf-turnstile-response.required' => 'Verifikasi keamanan belum diselesaikan. Silakan centang kotak Turnstile.',
        ]);

        $password = (string) $request->input('password');

        $user = User::where('username', $request->input('username'))->first();

        if (! $user || ! $this->passwordCocok($user, $password)) {
            return back()
                ->withErrors(['login' => 'Login gagal, username atau password yang anda masukkan salah!'])
                ->withInput($request->only('username'));
        }

        // Hash lama (md5) di-upgrade diam-diam saat login berhasil pertama kali.
        if (Hash::needsRehash((string) $user->password_hash)) {
            User::where('username', $user->username)->update(['password_hash' => Hash::make($password)]);
        }

        $request->session()->regenerate();

        Session::put('USERNAME', $user->username);
        Session::put('NAME', $user->name);
        Session::put('TYPE', strtolower((string) $user->type));

        return redirect()->route('penjualan.index');
    }

    private function passwordCocok(User $user, string $password): bool
    {
        $hash = (string) ($user->password_hash ?? '');
        if ($hash !== '' && Hash::check($password, $hash)) {
            return true;
        }

        return hash_equals((string) $user->password, md5($password));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['USERNAME', 'NAME', 'TYPE']);
        $request->session()->regenerate();

        return redirect()->route('login');
    }
}

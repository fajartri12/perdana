<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Session::get('TYPE') === 'admin', 403);

        $keyword = trim((string) $request->query('keyword', ''));
        $perPage = min(100, max(1, (int) $request->query('jml', 20)));
        $users = DB::table('users')
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('username', 'like', "%$keyword%")
                        ->orWhere('name', 'like', "%$keyword%")
                        ->orWhere('type', 'like', "%$keyword%");
                });
            })
            ->orderBy('username')
            ->paginate($perPage)
            ->withQueryString();

        return view('users.index', compact('keyword', 'perPage', 'users'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Session::get('TYPE') === 'admin', 403);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:10', 'alpha_dash'],
            'name' => ['required', 'string', 'min:3', 'max:30'],
            'password' => ['required', 'string', 'min:1', 'confirmed'],
            'type' => ['required', 'in:admin,kasir'],
        ]);

        if (DB::table('users')->where('username', $validated['username'])->exists()) {
            return back()->withErrors(['username' => 'Username sudah digunakan.'])->withInput();
        }

        DB::table('users')->insert([
            'username' => $validated['username'],
            'password' => md5($validated['password']),
            'password_hash' => Hash::make($validated['password']),
            'name' => $validated['name'],
            'type' => $validated['type'],
        ]);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function destroy(string $username): RedirectResponse
    {
        abort_unless(Session::get('TYPE') === 'admin', 403);

        if (strtolower($username) === 'admin' || $username === Session::get('USERNAME')) {
            return back()->withErrors(['user' => 'Akun admin dan akun yang sedang digunakan tidak dapat dihapus.']);
        }

        $deleted = DB::table('users')->where('username', $username)->delete();

        return redirect()->route('users.index')->with(
            $deleted ? 'success' : 'error',
            $deleted ? 'User berhasil dihapus.' : 'User tidak ditemukan.'
        );
    }
}

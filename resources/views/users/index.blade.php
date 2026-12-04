@extends('layouts.app')

@section('title', 'Data User Akses')

@section('content')
<div class="space-y-3 lg:space-y-4">
    <x-page-header title="Data User Akses" subtitle="Kelola akun pengguna dan hak akses aplikasi.">
        <span class="chip chip-neutral">{{ number_format($users->total(), 0, ',', '.') }} user</span>
    </x-page-header>

    <div class="flex flex-wrap items-start gap-2">

    <div class="w-full shrink-0 sm:w-[300px]">
        <div class="card">
            <div class="card-header">Input Data User</div>
            <div class="card-body">
                <form method="POST" action="{{ route('users.store') }}" autocomplete="off">
                    @csrf
                    <div class="grid grid-cols-[45%_1fr] items-center gap-x-2 gap-y-1.5">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}" minlength="3" maxlength="10" required class="input w-full">

                        <label for="name">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" minlength="3" maxlength="30" required class="input w-full">

                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required class="input w-full">

                        <label for="password_confirmation">Konfirmasi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required class="input w-full">

                        <label for="type">User Akses</label>
                        <select id="type" name="type" required class="input w-full">
                            <option value="admin" @selected(old('type', 'admin') === 'admin')>Admin</option>
                            <option value="kasir" @selected(old('type') === 'kasir')>Kasir</option>
                        </select>

                        <span></span>
                        <span><button type="submit" class="btn btn-primary">Input</button></span>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="min-w-0 flex-1 basis-[480px] space-y-3">
        <div class="card">
            <div class="card-header">Data User Akses</div>
            <div class="card-body">
                <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end justify-start gap-2 lg:justify-end">
                    <div class="flex items-center gap-1.5">
                        <label for="keyword" class="font-semibold text-slate-600">Pencarian</label>
                        <input type="text" id="keyword" name="keyword" value="{{ $keyword }}" size="24" placeholder="Username, nama, atau akses" class="input">
                    </div>
                    <div class="flex items-center gap-1.5">
                        <label for="jml" class="font-semibold text-slate-600">Jml</label>
                        <input type="number" id="jml" name="jml" value="{{ $perPage }}" min="1" max="100" class="input w-16 text-right">
                    </div>
                    <button type="submit" class="btn">Cari</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body overflow-x-auto p-0">
                @if($users->isEmpty())
                    <table class="data-table">
                        <tr>
                            <td class="px-3 py-6 text-center text-[14px]">
                                <strong>Tidak ada user yang cocok.</strong><br>
                                Ubah kata kunci pencarian atau tambahkan user baru lewat form di samping.
                            </td>
                        </tr>
                    </table>
                @else
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>User Akses</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($users as $row)
                                <tr>
                                    <td>{{ $row->username }}</td>
                                    <td>{{ $row->name }}</td>
                                    <td>{{ ucfirst($row->type) }}</td>
                                    <td class="text-center">
                                        @php
                                            $terkunci = strtolower((string) $row->username) === 'admin'
                                                || $row->username === session('USERNAME');
                                        @endphp
                                        @if($terkunci)
                                            <span class="text-slate-400">-</span>
                                        @else
                                            <form method="POST" action="{{ route('users.destroy', $row->username) }}" style="display:inline" onsubmit="return confirm('Username {{ $row->username }} akan dihapus?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-center">Jumlah User</td>
                                <td class="text-right">{{ $users->total() }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </div>
        </div>

        @include('partials.paginate', ['paginator' => $users])
    </div>
    </div>
</div>
@endsection

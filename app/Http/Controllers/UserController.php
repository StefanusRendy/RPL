<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Tambah Akun Baru (Admin, Operator, atau Pengguna EV)
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'peran' => 'required|in:Admin,Operator Charging Station,Pengguna EV',
        ], [
            'email.unique' => 'Email ini sudah terdaftar!',
            'password.min' => 'Password minimal 6 karakter!',
        ]);

        User::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'peran' => $request->peran,
            'status_akun' => 'Aktif',
        ]);

        return redirect()->back()->with('success', 'Akun berhasil ditambahkan!');
    }

    // Hapus Akun
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return redirect()->back()->with('success', 'Akun berhasil dihapus!');
    }
}
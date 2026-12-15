<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        // OUTPUT: Menampilkan halaman form login
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // INPUT: Mengambil dan memvalidasi email serta password dari form login
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $data['email'])->first();

        // Jika email belum ada, buat akun baru otomatis lalu langsung masuk
        if (! $user) {
            $namaAwal = Str::before($data['email'], '@') ?: 'User';
            $user = $this->buatDanLoginUser($namaAwal, $data['email'], $data['password'], $request);

            // OUTPUT: Mengarahkan ke halaman utama keuangan setelah akun baru dibuat & login
            return redirect()->intended(route('keuangan.index'));
        }

        // Jika email sudah ada, cek kecocokan email dan password
        if (Auth::attempt([
            'email' => $data['email'],
            'password' => $data['password'],
        ], $request->boolean('remember'))) {
            $request->session()->regenerate();

            // OUTPUT: Mengarahkan ke halaman utama keuangan setelah login berhasil
            return redirect()->intended(route('keuangan.index'));
        }

        // OUTPUT: Mengembalikan ke form login dengan pesan error jika password salah
        return back()->withErrors([
            'email' => 'Email sudah terdaftar, tetapi password yang dimasukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        // OUTPUT: Menampilkan halaman form pendaftaran akun baru
        return view('auth.register');
    }

    public function register(Request $request)
    {
        // INPUT: Mengambil dan memvalidasi nama, email unik, dan konfirmasi password dari form register
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = $this->buatDanLoginUser($data['name'], $data['email'], $data['password'], $request);

        // OUTPUT: Mengarahkan ke halaman utama keuangan setelah registrasi & login berhasil
        return redirect()->route('keuangan.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        // Menghapus sesi lama dan membuat token baru agar sesi aman
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // OUTPUT: Mengarahkan kembali ke halaman login dengan pesan sukses logout
        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }

    private function buatDanLoginUser(string $name, string $email, string $password, Request $request): User
    {
        // Menyimpan user baru ke tabel users dengan password ter-hash
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $user;
    }
}
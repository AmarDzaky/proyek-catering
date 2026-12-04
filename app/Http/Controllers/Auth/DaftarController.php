<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Scalar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class DaftarController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        // Email dibakukan huruf kecil supaya "A@x.com" dan "a@x.com" tidak jadi dua akun.
        $request->merge(['email' => mb_strtolower(trim(Scalar::str($request->input('email'))))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'no_hp' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['required', 'string', 'max:500'],
        ]);

        // 'role' tidak ikut input: akun baru selalu pelanggan (bawaan kolom).
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate();

        // Gagal kirim email (SMTP bermasalah) tidak boleh menggagalkan pendaftaran;
        // pelanggan bisa meminta kirim ulang dari halaman verifikasi.
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect('/email/verify')->with('ok', 'Akun dibuat. Cek email Anda untuk verifikasi sebelum memesan.');
    }
}

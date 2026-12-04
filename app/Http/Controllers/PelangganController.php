<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PelangganController extends Controller
{
    public function riwayat(Request $request)
    {
        $pesanan = $request->user()->pesanan()
            ->with('detailPesanan.menu')
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('pelanggan.riwayat', compact('pesanan'));
    }

    public function profil(Request $request)
    {
        return view('pelanggan.profil', ['user' => $request->user()]);
    }

    public function updateProfil(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['required', 'string', 'max:500'],
            // Ganti password bersifat opsional; wajib menyebut password saat ini.
            'password' => ['nullable', 'confirmed', Password::min(8), 'required_with:password_lama'],
            'password_lama' => ['nullable', 'required_with:password', 'current_password'],
        ]);

        $data['email'] = mb_strtolower(trim($data['email']));
        if (empty($data['password'])) {
            unset($data['password']);
        }
        unset($data['password_lama']);

        $user->fill($data);

        // Email baru harus dibuktikan lagi; tanpa ini verifikasi bisa dilewati lewat ganti email.
        $emailBerubah = $user->isDirty('email');
        if ($emailBerubah) {
            $user->forceFill(['email_verified_at' => null]);
        }

        $user->save();

        if ($emailBerubah) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);
            }

            return redirect('/email/verify')->with('ok', 'Email diganti. Cek email baru Anda untuk verifikasi.');
        }

        return redirect('/profil')->with('ok', 'Profil diperbarui.');
    }
}

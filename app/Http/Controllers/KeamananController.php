<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class KeamananController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $aktif = $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;
        $menunggu = $user->two_factor_secret !== null && ! $aktif;

        return view('keamanan.index', [
            'aktif' => $aktif,
            'menunggu' => $menunggu,
            'qrSvg' => $menunggu ? $user->twoFactorQrCodeSvg() : null,
            'kunci' => $menunggu ? decrypt($user->two_factor_secret) : null,
            // Kode pemulihan hanya ditampilkan tepat setelah dibuat.
            'kodePemulihan' => in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated'], true)
                ? $user->recoveryCodes()
                : [],
            'sisaKode' => $aktif ? count($user->recoveryCodes()) : 0,
        ]);
    }
}

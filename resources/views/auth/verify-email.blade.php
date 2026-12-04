@extends('layouts.app')

@section('title', 'Verifikasi Email')
@section('content')
    <div class="card thanks-card">
        <div class="thanks-icon">
            <x-icon name="check" :size="28" />
        </div>
        <h1 class="thanks-title">Verifikasi email Anda</h1>
        <p class="thanks-text">
            Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>.
            Klik tautan itu untuk mulai memesan. Cek juga folder spam.
        </p>

        @if(session('status') === 'verification-link-sent')
            <div class="alert alert-ok" role="status">Tautan verifikasi baru sudah dikirim.</div>
        @endif

        <div class="thanks-actions">
            <form method="POST" action="{{ url('/email/verification-notification') }}" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-primary">Kirim ulang email</button>
            </form>
            <a href="{{ url('/profil') }}" class="btn btn-ghost">Salah email? Ubah di profil</a>
        </div>
    </div>
@endsection

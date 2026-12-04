@extends('layouts.app')

@section('title', 'Konfirmasi Password')
@section('content')
    <div class="pagehead">
        <h1>Konfirmasi password</h1>
        <div class="sub">Demi keamanan, masukkan password Anda untuk melanjutkan.</div>
    </div>

    <div class="card card-narrow">
        <form method="POST" action="{{ url('/user/confirm-password') }}">
            @csrf
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required autofocus>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Konfirmasi</button>
                <a href="{{ url('/keamanan') }}" class="btn btn-ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection

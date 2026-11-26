@extends('layouts.app')
@section('title', 'Masuk | DilzzHotel')
@section('content')
<section class="auth-page auth-page-simple">
    <div class="auth-page-back">
        <a href="{{ route('home') }}" class="stay-outline-button auth-back-button">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
        </a>
    </div>
    <div class="auth-simple-card">
        <div class="auth-card-inner">
            <span class="auth-eyebrow">Selamat datang kembali</span>
            <h1>Masuk ke DilzzHotel</h1>
            <p class="auth-description">Masuk untuk melanjutkan ke akun DilzzHotel.</p>

            <form method="POST" action="{{ route('login.submit') }}" class="auth-form">
                @csrf
                <div class="auth-field">
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        autocomplete="email"
                        placeholder="nama@email.com"
                        aria-describedby="email-error"
                        required
                    >
                    @error('email')
                        <div id="email-error" class="auth-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password" class="form-label">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        autocomplete="current-password"
                        placeholder="Masukkan password"
                        aria-describedby="password-error"
                        required
                    >
                    @error('password')
                        <div id="password-error" class="auth-error">{{ $message }}</div>
                    @enderror
                </div>
                <button type="submit" class="auth-submit">Masuk</button>
            </form>

            <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
        </div>
    </div>
</section>
@endsection
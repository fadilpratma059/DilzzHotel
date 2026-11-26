@extends('layouts.app')
@section('title', 'Daftar | DilzzHotel')
@section('content')
<section class="auth-page">
    <div class="auth-page-back">
        <a href="{{ route('home') }}" class="stay-outline-button auth-back-button">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali
        </a>
    </div>
    <div class="auth-shell auth-shell-register">
        @include('auth._visual')
        <div class="auth-card">
            <div class="auth-card-inner">
                <span class="auth-eyebrow">Mulai perjalananmu</span>
                <h1>Buat akun DilzzHotel</h1>
                <p class="auth-description">Daftar sekali, lalu pesan kamar dan pantau reservasi dengan mudah.</p>

                <form method="POST" action="{{ route('register.submit') }}" class="auth-form">
                    @csrf
                    <div class="auth-field">
                        <label for="name" class="form-label">Nama lengkap</label>
                        <div class="auth-input-wrap">
                            <i class="fa-regular fa-user auth-input-icon" aria-hidden="true"></i>
                            <input
                                id="name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                class="form-control @error('name') is-invalid @enderror"
                                autocomplete="name"
                                placeholder="Nama kamu"
                                aria-describedby="name-error"
                                required
                            >
                        </div>
                        @error('name')
                            <div id="name-error" class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="auth-field">
                        <label for="email" class="form-label">Email</label>
                        <div class="auth-input-wrap">
                            <i class="fa-regular fa-envelope auth-input-icon" aria-hidden="true"></i>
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
                        </div>
                        @error('email')
                            <div id="email-error" class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="auth-field">
                        <label for="password" class="form-label">Password</label>
                        <div class="auth-input-wrap">
                            <i class="fa-solid fa-lock auth-input-icon" aria-hidden="true"></i>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                autocomplete="new-password"
                                placeholder="Minimal 6 karakter"
                                aria-describedby="password-error"
                                minlength="6"
                                required
                            >
                        </div>
                        @error('password')
                            <div id="password-error" class="auth-error">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="auth-field">
                        <label for="password_confirmation" class="form-label">Konfirmasi password</label>
                        <div class="auth-input-wrap">
                            <i class="fa-solid fa-shield-halved auth-input-icon" aria-hidden="true"></i>
                            <input
                                id="password_confirmation"
                                type="password"
                                name="password_confirmation"
                                class="form-control"
                                autocomplete="new-password"
                                placeholder="Ulangi password"
                                required
                            >
                        </div>
                    </div>
                    <button type="submit" class="auth-submit">
                        Daftar akun <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
            </div>
        </div>
    </div>
</section>
@endsection
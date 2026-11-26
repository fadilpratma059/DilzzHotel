@extends('layouts.app')
@section('title', 'DilzzHotel')
@section('content')
<section class="stay-empty">
    <div class="stay-empty-icon"><i class="fa-solid fa-hotel"></i></div>
    <h1>Profil DilzzHotel sedang disiapkan</h1>
    <p>Informasi hotel dan pilihan kamar akan tampil di sini setelah profil hotel tersedia.</p>
    @auth
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('admin.hotel.index') }}" class="stay-primary-button">Kelola profil hotel</a>
        @endif
    @endauth
</section>
@endsection

@extends('layouts.app')
@section('title', 'Dashboard admin | DilzzHotel')
@section('content')
<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-solid fa-shield-halved"></i> Ruang pengelola</span>
        <h1>Dashboard admin</h1>
        <p>Pantau ringkasan hotel, kamar, booking, dan estimasi pendapatan.</p>
    </div>
</section>

@include('admin._nav')

<section class="admin-stats" aria-label="Ringkasan dashboard">
    <a href="{{ route('admin.hotel.index') }}" class="admin-stat-card">
        <span class="admin-stat-icon"><i class="fa-solid fa-hotel"></i></span>
        <div><span>Total hotel</span><strong>{{ number_format($totalHotel, 0, ',', '.') }}</strong></div>
    </a>
    <a href="{{ route('admin.kamar.index') }}" class="admin-stat-card">
        <span class="admin-stat-icon"><i class="fa-solid fa-bed"></i></span>
        <div><span>Total kamar</span><strong>{{ number_format($totalKamar, 0, ',', '.') }}</strong></div>
    </a>
    <a href="{{ route('admin.booking.index') }}" class="admin-stat-card">
        <span class="admin-stat-icon"><i class="fa-regular fa-clock"></i></span>
        <div><span>Booking pending</span><strong>{{ number_format($pendingCount, 0, ',', '.') }}</strong></div>
    </a>
    <article class="admin-stat-card admin-stat-income">
        <span class="admin-stat-icon"><i class="fa-solid fa-wallet"></i></span>
        <div><span>Estimasi pendapatan</span><strong>Rp{{ number_format($estimasiPendapatan, 0, ',', '.') }}</strong></div>
    </article>
</section>

<section class="admin-quick-links">
    <a href="{{ route('admin.booking.index') }}"><i class="fa-regular fa-calendar-check"></i><span><strong>Kelola booking</strong><small>Konfirmasi status dan catatan</small></span><i class="fa-solid fa-arrow-right"></i></a>
    <a href="{{ route('admin.hotel.index') }}"><i class="fa-solid fa-hotel"></i><span><strong>Kelola hotel</strong><small>Perbarui profil DilzzHotel</small></span><i class="fa-solid fa-arrow-right"></i></a>
    <a href="{{ route('admin.kamar.index') }}"><i class="fa-solid fa-bed"></i><span><strong>Kelola kamar</strong><small>Atur harga dan stok kamar</small></span><i class="fa-solid fa-arrow-right"></i></a>
</section>
@endsection

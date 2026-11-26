@extends('layouts.app')
@section('title', 'Hotel admin | DilzzHotel')
@section('content')
<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-solid fa-hotel"></i> Ruang pengelola</span>
        <h1>Hotel</h1>
        <p>Kelola profil DilzzHotel dan informasi penginapan.</p>
    </div>
</section>

@include('admin._nav')

@if($daftarHotel->isEmpty())
<section class="admin-section">
    <div class="admin-section-heading"><span class="admin-step">01</span><div><h2>Buat profil hotel</h2><p>Masukkan informasi utama DilzzHotel agar dapat ditemukan pengguna.</p></div></div>
    <form action="{{ route('admin.hotel.store') }}" method="POST" enctype="multipart/form-data" class="admin-form-card">
        @csrf
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label">Nama hotel</label><input type="text" name="nama_hotel" value="{{ old('nama_hotel') }}" class="form-control" required></div>
            <div class="col-md-3"><label class="form-label">Kota</label><input type="text" name="kota" value="{{ old('kota') }}" class="form-control" required></div>
            <div class="col-md-5"><label class="form-label">Alamat</label><input type="text" name="alamat" value="{{ old('alamat') }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label">WhatsApp admin hotel</label><input type="tel" name="nomor_whatsapp" value="{{ old('nomor_whatsapp') }}" class="form-control" placeholder="Contoh: 0895..."></div>
            <div class="col-md-4"><label class="form-label">Tautan Instagram</label><input type="url" name="instagram_url" value="{{ old('instagram_url') }}" class="form-control" placeholder="https://www.instagram.com/nama_akun/"></div>
            <div class="col-md-7"><label class="form-label">Deskripsi</label><textarea name="deskripsi" rows="2" class="form-control">{{ old('deskripsi') }}</textarea></div>
            <div class="col-md-5"><label class="form-label">Foto hotel</label><input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
        </div>
        <button type="submit" class="stay-primary-button mt-3"><i class="fa-solid fa-plus"></i> Simpan hotel</button>
    </form>
</section>
@endif

<section class="admin-section">
    <div class="admin-section-heading"><span class="admin-step">{{ $daftarHotel->isEmpty() ? '02' : '01' }}</span><div><h2>Profil hotel</h2><p>{{ $daftarHotel->count() }} hotel dikelola di DilzzHotel.</p></div></div>
    <div class="admin-inventory">
        @forelse($daftarHotel as $itemHotel)
            <article class="admin-hotel-item">
                <div class="admin-hotel-summary">
                    <img src="{{ $itemHotel->gambarUrl() }}" alt="{{ $itemHotel->nama_hotel }}">
                    <div><h3>{{ $itemHotel->nama_hotel }}</h3><span><i class="fa-solid fa-location-dot"></i> {{ $itemHotel->kota }} · {{ $itemHotel->kamar_count }} tipe kamar · WhatsApp {{ $itemHotel->nomor_whatsapp ?: 'belum diatur' }}</span></div>
                    <div class="admin-item-actions">
                        <a href="{{ route('admin.hotel.edit', $itemHotel) }}" class="admin-edit-button"><i class="fa-regular fa-pen-to-square"></i><span>Edit</span></a>
                    </div>
                </div>
            </article>
        @empty
            <div class="stay-empty"><div class="stay-empty-icon"><i class="fa-solid fa-hotel"></i></div><h3>Profil hotel belum tersedia</h3><p>Buat profil DilzzHotel melalui formulir di atas.</p></div>
        @endforelse
    </div>
</section>
@endsection

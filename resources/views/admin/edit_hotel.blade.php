@extends('layouts.app')
@section('title', 'Edit hotel | DilzzHotel')
@section('content')
<a href="{{ route('admin.hotel.index') }}" class="stay-back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke hotel</a>

<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-regular fa-pen-to-square"></i> Data hotel</span>
        <h1>Edit hotel</h1>
        <p>Perbarui informasi dan foto {{ $hotel->nama_hotel }}.</p>
    </div>
</section>

@include('admin._nav')

<form action="{{ route('admin.hotel.update', $hotel) }}" method="POST" enctype="multipart/form-data" class="admin-form-card">
    @csrf
    @method('PATCH')
    <div class="row g-3">
        <div class="col-md-4">
            <label for="nama_hotel" class="form-label">Nama hotel</label>
            <input id="nama_hotel" type="text" name="nama_hotel" value="{{ old('nama_hotel', $hotel->nama_hotel) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label for="kota" class="form-label">Kota</label>
            <input id="kota" type="text" name="kota" value="{{ old('kota', $hotel->kota) }}" class="form-control" required>
        </div>
        <div class="col-md-5">
            <label for="alamat" class="form-label">Alamat</label>
            <input id="alamat" type="text" name="alamat" value="{{ old('alamat', $hotel->alamat) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label for="nomor_whatsapp" class="form-label">WhatsApp admin hotel</label>
            <input id="nomor_whatsapp" type="tel" name="nomor_whatsapp" value="{{ old('nomor_whatsapp', $hotel->nomor_whatsapp) }}" class="form-control" placeholder="Contoh: 0895...">
        </div>
        <div class="col-md-4">
            <label for="instagram_url" class="form-label">Tautan Instagram</label>
            <input id="instagram_url" type="url" name="instagram_url" value="{{ old('instagram_url', $hotel->instagram_url) }}" class="form-control" placeholder="https://www.instagram.com/nama_akun/">
        </div>
        <div class="col-md-7">
            <label for="deskripsi" class="form-label">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="3" class="form-control">{{ old('deskripsi', $hotel->deskripsi) }}</textarea>
        </div>
        <div class="col-md-5">
            <label for="gambar" class="form-label">Ganti foto hotel</label>
            <input id="gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="form-control">
            <img src="{{ $hotel->gambarUrl() }}" alt="{{ $hotel->nama_hotel }}" class="admin-edit-image mt-2">
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="stay-primary-button"><i class="fa-solid fa-floppy-disk"></i> Simpan perubahan</button>
        <a href="{{ route('admin.hotel.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection

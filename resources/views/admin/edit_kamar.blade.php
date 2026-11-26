@extends('layouts.app')
@section('title', 'Edit kamar | DilzzHotel')
@section('content')
<a href="{{ route('admin.kamar.index') }}" class="stay-back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke kamar</a>

<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-regular fa-pen-to-square"></i> Data kamar</span>
        <h1>Edit kamar</h1>
        <p>Perbarui informasi {{ $kamar->nama_kamar }}.</p>
    </div>
</section>

@include('admin._nav')

<form action="{{ route('admin.kamar.update', $kamar) }}" method="POST" enctype="multipart/form-data" class="admin-form-card">
    @csrf
    @method('PATCH')
    <div class="row g-3">
        <div class="col-md-4">
            <label for="hotel_id" class="form-label">Hotel</label>
            <select id="hotel_id" name="hotel_id" class="form-select" required>
                @foreach($daftarHotel as $itemHotel)
                    <option value="{{ $itemHotel->id }}" @selected(old('hotel_id', $kamar->hotel_id) == $itemHotel->id)>{{ $itemHotel->nama_hotel }} — {{ $itemHotel->kota }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="nama_kamar" class="form-label">Nama kamar</label>
            <input id="nama_kamar" type="text" name="nama_kamar" value="{{ old('nama_kamar', $kamar->nama_kamar) }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label for="tipe_kamar" class="form-label">Tipe kamar</label>
            <select id="tipe_kamar" name="tipe_kamar" class="form-select" required>
                @if(!array_key_exists($kamar->tipe_kamar, $daftarTipeKamar))
                    <option value="{{ $kamar->tipe_kamar }}" selected>{{ ucfirst($kamar->tipe_kamar) }} (tipe saat ini)</option>
                @endif
                @foreach($daftarTipeKamar as $nilaiTipe => $namaTipe)
                    <option value="{{ $nilaiTipe }}" @selected(old('tipe_kamar', $kamar->tipe_kamar) === $nilaiTipe)>{{ $namaTipe }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="harga_per_malam" class="form-label">Harga per malam (Rp)</label>
            <input id="harga_per_malam" type="number" name="harga_per_malam" value="{{ old('harga_per_malam', $kamar->harga_per_malam) }}" min="1" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label for="jumlah_kamar" class="form-label">Jumlah unit</label>
            <input id="jumlah_kamar" type="number" name="jumlah_kamar" value="{{ old('jumlah_kamar', $kamar->jumlah_kamar) }}" min="1" class="form-control" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Nomor kamar saat ini</label>
            <p class="form-control-plaintext">{{ $kamar->unitKamar->pluck('nomor_kamar')->join(', ') ?: 'Belum ada nomor kamar' }}</p>
            <small class="text-muted">Nomor baru akan dibuat otomatis jika jumlah unit ditambah.</small>
        </div>
        <div class="col-md-3">
            <label for="fasilitas" class="form-label">Fasilitas</label>
            <input id="fasilitas" type="text" name="fasilitas" value="{{ old('fasilitas', $kamar->fasilitas) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label for="gambar" class="form-label">Ganti foto kamar</label>
            <input id="gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="form-control">
            <img src="{{ $kamar->gambarUrl() }}" alt="{{ $kamar->nama_kamar }}" class="admin-edit-image mt-2">
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="stay-primary-button"><i class="fa-solid fa-floppy-disk"></i> Simpan perubahan</button>
        <a href="{{ route('admin.kamar.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection

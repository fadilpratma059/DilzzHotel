@extends('layouts.app')
@section('title', 'Kamar admin | DilzzHotel')
@section('content')
<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-solid fa-bed"></i> Ruang pengelola</span>
        <h1>Kamar</h1>
        <p>Kelola tipe kamar, ketersediaan, dan harga per malam.</p>
    </div>
</section>

@include('admin._nav')

<section class="admin-section">
    <div class="admin-section-heading"><span class="admin-step">01</span><div><h2>Daftarkan kamar</h2><p>Pilih tipe kamar dari daftar; satu hotel dapat menyediakan beberapa tipe.</p></div></div>
    @if($daftarHotel->isEmpty())
        <div class="stay-empty"><div class="stay-empty-icon"><i class="fa-solid fa-hotel"></i></div><h3>Tambahkan hotel terlebih dahulu</h3><p>Kamar harus terhubung ke hotel sebelum dapat didaftarkan.</p><a href="{{ route('admin.hotel.index') }}" class="stay-primary-button mt-3">Buka halaman hotel</a></div>
    @else
        <form action="{{ route('admin.kamar.store') }}" method="POST" enctype="multipart/form-data" class="admin-form-card">
            @csrf
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Hotel</label><select name="hotel_id" class="form-select" required><option value="">Pilih hotel</option>@foreach($daftarHotel as $itemHotel)<option value="{{ $itemHotel->id }}" @selected(old('hotel_id') == $itemHotel->id)>{{ $itemHotel->nama_hotel }} — {{ $itemHotel->kota }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Nama kamar</label><input type="text" name="nama_kamar" value="{{ old('nama_kamar') }}" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Tipe kamar</label><select name="tipe_kamar" class="form-select" required><option value="">Pilih tipe kamar</option>@foreach($daftarTipeKamar as $nilaiTipe => $namaTipe)<option value="{{ $nilaiTipe }}" @selected(old('tipe_kamar') === $nilaiTipe)>{{ $namaTipe }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Harga per malam (Rp)</label><input type="number" name="harga_per_malam" value="{{ old('harga_per_malam') }}" min="1" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Jumlah unit</label><input type="number" name="jumlah_kamar" value="{{ old('jumlah_kamar', 1) }}" min="1" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Fasilitas</label><input type="text" name="fasilitas" value="{{ old('fasilitas') }}" class="form-control" placeholder="Wi-Fi, sarapan, ..."></div>
                <div class="col-md-4"><label class="form-label">Foto kamar</label><input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
            </div>
            <p class="small text-muted mt-3 mb-0">Nomor kamar dibuat otomatis sesuai jumlah unit dan tidak duplikat dalam satu hotel.</p>
            <button type="submit" class="stay-primary-button mt-3"><i class="fa-solid fa-plus"></i> Simpan kamar</button>
        </form>
    @endif
</section>

<section class="admin-section">
    <div class="admin-section-heading"><span class="admin-step">02</span><div><h2>Daftar kamar</h2><p>{{ $daftarKamar->count() }} data kamar terdaftar.</p></div></div>
    <div class="admin-inventory">
        @forelse($daftarKamar as $itemKamar)
            <article class="admin-hotel-item">
                <div class="admin-room-item admin-room-page-item">
                    <img src="{{ $itemKamar->gambarUrl() }}" alt="{{ $itemKamar->nama_kamar }}">
                    <div class="admin-room-copy"><strong>{{ $itemKamar->nama_kamar }}</strong><span>{{ $itemKamar->hotel->nama_hotel ?? '-' }} · {{ $itemKamar->tipe_kamar }} · {{ $itemKamar->jumlah_kamar }} unit · nomor {{ $itemKamar->unitKamar->pluck('nomor_kamar')->join(', ') ?: 'belum diatur' }} · Rp{{ number_format($itemKamar->harga_per_malam, 0, ',', '.') }}/malam</span></div>
                    <div class="admin-item-actions">
                        <a href="{{ route('admin.kamar.edit', $itemKamar) }}" class="admin-edit-button"><i class="fa-regular fa-pen-to-square"></i><span>Edit</span></a>
                        @if($itemKamar->booking_count === 0)
                            <form action="{{ route('admin.kamar.destroy', $itemKamar) }}" method="POST" onsubmit="return confirm('Hapus kamar ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-delete-button"><i class="fa-regular fa-trash-can"></i><span>Hapus</span></button>
                            </form>
                        @else
                            <span class="admin-history-note">{{ $itemKamar->booking_count }} riwayat booking</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="stay-empty"><div class="stay-empty-icon"><i class="fa-solid fa-bed"></i></div><h3>Belum ada kamar</h3><p>Tambahkan kamar pertama melalui formulir di atas.</p></div>
        @endforelse
    </div>
</section>
@endsection

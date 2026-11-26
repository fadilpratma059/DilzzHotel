@extends('layouts.app')
@section('title', 'Booking admin | DilzzHotel')
@section('content')
<section class="admin-heading">
    <div>
        <span class="stay-eyebrow"><i class="fa-regular fa-calendar-check"></i> Ruang pengelola</span>
        <h1>Booking</h1>
        <p>Tentukan nomor kamar untuk booking, lalu perbarui statusnya.</p>
    </div>
    <div class="admin-pending"><i class="fa-regular fa-bell"></i><strong>{{ $pendingCount }}</strong><span>booking menunggu</span></div>
</section>

@include('admin._nav')

<section class="admin-section">
    <div class="table-responsive admin-table-wrap">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Pengguna</th><th>Hotel</th><th>Nama kamar</th><th>Tanggal</th><th>Total</th><th>Status & catatan</th></tr>
            </thead>
            <tbody>
                @forelse($daftarBooking as $itemBooking)
                    <tr>
                        <td><strong>{{ $itemBooking->user->name ?? '-' }}</strong><br><span>{{ $itemBooking->user->email ?? '' }}</span></td>
                        <td>{{ $itemBooking->kamar->hotel->nama_hotel ?? '-' }}</td>
                        <td>{{ $itemBooking->kamar->nama_kamar ?? '-' }}<br><span>Nomor {{ $itemBooking->unitKamar->nomor_kamar ?? 'belum ditentukan' }}</span></td>
                        <td>{{ $itemBooking->check_in }}<br><span>s/d {{ $itemBooking->check_out }} · {{ $itemBooking->total_malam }} malam</span></td>
                        <td>Rp{{ number_format($itemBooking->total_harga, 0, ',', '.') }}</td>
                        <td>
                            @if($itemBooking->status === 'checkout')
                                <span class="stay-status stay-status-checkout">SUDAH CHECKOUT</span>
                                @if($itemBooking->catatan_admin)<div class="small text-muted mt-1">{{ $itemBooking->catatan_admin }}</div>@endif
                            @else
                                <form action="{{ route('admin.booking.update', $itemBooking) }}" method="POST" class="admin-status-form">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm">
                                        <option value="pending" @selected($itemBooking->status === 'pending')>Menunggu</option>
                                        <option value="dikonfirmasi" @selected($itemBooking->status === 'dikonfirmasi')>Dikonfirmasi</option>
                                        <option value="ditolak" @selected($itemBooking->status === 'ditolak')>Ditolak</option>
                                    </select>
                                    <select name="unit_kamar_id" class="form-select form-select-sm" aria-label="Nomor kamar">
                                        <option value="">Pilih nomor kamar</option>
                                        @foreach($itemBooking->kamar->unitKamar as $unitKamar)
                                            <option value="{{ $unitKamar->id }}" @selected($itemBooking->unit_kamar_id == $unitKamar->id)>{{ $unitKamar->nomor_kamar }}</option>
                                        @endforeach
                                    </select>
                                    @error('unit_kamar_id')<small class="text-danger">{{ $message }}</small>@enderror
                                    <input type="text" name="catatan_admin" value="{{ $itemBooking->catatan_admin }}" placeholder="Catatan untuk pengguna" class="form-control form-control-sm">
                                    <button type="submit" class="btn btn-sm btn-dark" aria-label="Simpan status"><i class="fa-solid fa-floppy-disk"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada booking masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

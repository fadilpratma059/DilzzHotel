@extends('layouts.app')
@section('title', $hotel->nama_hotel.' | DilzzHotel')
@section('content')
<section class="stay-detail-heading">
    <div>
        <div class="stay-detail-location">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
            <span class="stay-detail-location-city">{{ $hotel->kota }}</span>
            <span class="stay-detail-location-separator" aria-hidden="true">·</span>
            <span>{{ $hotel->alamat }}</span>
        </div>
        <h1>{{ $hotel->nama_hotel }}</h1>
        @if($tautanWhatsapp)
            <a href="{{ $tautanWhatsapp }}" class="stay-outline-button mt-2" target="_blank" rel="noopener noreferrer">
                <i class="fa-brands fa-whatsapp"></i> Hubungi admin hotel
            </a>
        @endif
        @if($hotel->instagram_url)
            <a href="{{ $hotel->instagram_url }}" class="stay-outline-button mt-2" target="_blank" rel="noopener noreferrer">
                <i class="fa-brands fa-instagram"></i> Lihat Instagram
            </a>
        @endif
    </div>
</section>

<div class="stay-detail-photo">
    <img
        src="{{ $hotel->gambarUrl() }}"
        alt="{{ $hotel->nama_hotel }}"
        fetchpriority="high"
    >
</div>

<div class="stay-detail-intro">
    <div>
        <span class="stay-eyebrow">Pengalaman menginap</span>
        <h2>Kenali tempatnya</h2>
        <p>{{ $hotel->deskripsi ?: 'Temukan kenyamanan dan suasana terbaik untuk perjalananmu di '.$hotel->nama_hotel.'.' }}</p>
    </div>
    <form method="GET" action="{{ route('hotel.show', $hotel) }}" class="stay-date-search">
        <input type="hidden" name="tipe_kamar" value="{{ $tanggal['tipe_kamar'] ?? '' }}">
        <input type="hidden" name="urut_harga" value="{{ $tanggal['urut_harga'] ?? '' }}">
        <label>Check-in<input type="date" name="check_in" value="{{ $tanggal['check_in'] ?? '' }}" min="{{ now()->toDateString() }}" required></label>
        <label>Check-out<input type="date" name="check_out" value="{{ $tanggal['check_out'] ?? '' }}" min="{{ now()->addDay()->toDateString() }}" required></label>
        <button type="submit" class="stay-primary-button"><i class="fa-solid fa-magnifying-glass"></i> Cek kamar</button>
    </form>
</div>

<div class="stay-section-heading stay-room-heading">
    <div>
        <span class="stay-eyebrow">{{ $adaTanggal ? 'Ketersediaan sesuai tanggal pilihan' : 'Pilih yang paling nyaman' }}</span>
        <h2>Kamar di {{ $hotel->nama_hotel }}</h2>
    </div>
    @if($adaTanggal)
        <span class="stay-result-count">{{ $tanggal['check_in'] }} — {{ $tanggal['check_out'] }}</span>
    @endif
</div>

<form method="GET" action="{{ route('hotel.show', $hotel) }}" class="stay-room-filter">
    <input type="hidden" name="check_in" value="{{ $tanggal['check_in'] ?? '' }}">
    <input type="hidden" name="check_out" value="{{ $tanggal['check_out'] ?? '' }}">
    <label>
        <span>Pilih tipe kamar</span>
        <select name="tipe_kamar" class="form-select">
            <option value="">Semua tipe</option>
            @foreach($tipeKamarTersedia as $tipeKamar)
                <option value="{{ $tipeKamar }}" @selected(($tanggal['tipe_kamar'] ?? '') === $tipeKamar)>{{ ucfirst($tipeKamar) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Urutkan harga</span>
        <select name="urut_harga" class="form-select">
            <option value="">Harga default</option>
            <option value="termurah" @selected(($tanggal['urut_harga'] ?? '') === 'termurah')>Termurah</option>
            <option value="termahal" @selected(($tanggal['urut_harga'] ?? '') === 'termahal')>Termahal</option>
        </select>
    </label>
    <button type="submit" class="btn btn-outline-dark">Terapkan filter</button>
    @if(!empty($tanggal['tipe_kamar']) || !empty($tanggal['urut_harga']))
        <a href="{{ route('hotel.show', ['hotel' => $hotel, 'check_in' => $tanggal['check_in'] ?? null, 'check_out' => $tanggal['check_out'] ?? null]) }}" class="btn btn-link text-muted">Hapus filter</a>
    @endif
</form>

<div class="stay-room-grid">
    @forelse($hotel->kamar as $itemKamar)
        <article class="stay-room-card">
            <img
                src="{{ $itemKamar->gambarUrl() }}"
                alt="{{ $itemKamar->nama_kamar }}"
                class="stay-room-image"
                loading="lazy"
            >
            <div class="stay-room-content">
                <div class="stay-room-title">
                    <div><span class="stay-room-type">{{ $itemKamar->tipe_kamar }}</span><h3>{{ $itemKamar->nama_kamar }}</h3></div>
                    <span class="stay-room-price">Rp{{ number_format($itemKamar->harga_per_malam, 0, ',', '.') }}<small>/malam</small></span>
                </div>
                <details class="stay-item-details stay-room-details" name="detail-hotel">
                    <summary><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Lihat detail kamar</summary>
                    <div class="stay-item-details-panel">
                        <strong>Fasilitas kamar</strong>
                        <p class="stay-room-facilities"><i class="fa-solid fa-wifi"></i> {{ $itemKamar->fasilitas ?: 'Fasilitas belum dicantumkan.' }}</p>
                    </div>
                </details>
                <div class="stay-room-availability {{ $itemKamar->available_rooms === 0 ? 'is-unavailable' : '' }}">
                    <i class="fa-solid {{ $itemKamar->available_rooms === 0 ? 'fa-circle-xmark' : 'fa-circle-check' }}"></i>
                    @if($adaTanggal)
                        {{ $itemKamar->available_rooms }} kamar tersedia pada tanggal pilihan
                    @else
                        {{ $itemKamar->jumlah_kamar }} unit tersedia, cek tanggal sebelum booking
                    @endif
                </div>
                @auth
                    @if(auth()->user()->role !== 'admin')
                        <form action="{{ route('booking.store', $itemKamar) }}" method="POST" class="stay-booking-form">
                            @csrf
                            <label>Check-in<input type="date" name="check_in" value="{{ $tanggal['check_in'] ?? '' }}" min="{{ now()->toDateString() }}" required data-date-check-in></label>
                            <label>Check-out<input type="date" name="check_out" value="{{ $tanggal['check_out'] ?? '' }}" min="{{ now()->addDay()->toDateString() }}" required data-date-check-out></label>
                            <input type="hidden" data-harga-per-malam value="{{ $itemKamar->harga_per_malam }}">
                            <p class="stay-price-estimate" data-price-estimate aria-live="polite">Pilih tanggal untuk melihat estimasi harga.</p>
                            <button type="submit" class="stay-primary-button" @disabled($itemKamar->available_rooms === 0)>
                                <i class="fa-solid fa-calendar-check"></i> Booking kamar
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="stay-primary-button w-100"><i class="fa-solid fa-right-to-bracket"></i> Masuk untuk booking</a>
                @endauth
            </div>
        </article>
    @empty
        <section class="stay-empty stay-room-empty">
            <div class="stay-empty-icon"><i class="fa-solid fa-bed"></i></div>
            <h3>Kamar belum tersedia</h3>
            <p>Admin belum menambahkan kamar untuk hotel ini.</p>
        </section>
    @endforelse
</div>

@auth
    @if(auth()->user()->role !== 'admin')
        <section class="stay-bookings">
            <div class="stay-section-heading">
                <div>
                    <span class="stay-eyebrow">Perjalananmu</span>
                    <h2>Booking saya</h2>
                </div>
            </div>
            <div class="table-responsive stay-booking-table">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr><th>Hotel & kamar</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @forelse($riwayatBooking as $itemBooking)
                            <tr>
                                <td>
                                    <strong>{{ $itemBooking->kamar->hotel->nama_hotel ?? '-' }}</strong><br>
                                    <span>{{ $itemBooking->kamar->nama_kamar ?? '-' }} · {{ $itemBooking->total_malam }} malam</span>
                                    <details class="stay-item-details stay-booking-details" name="detail-hotel">
                                        <summary><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Lihat detail booking</summary>
                                        <div class="stay-item-details-panel">
                                            <dl>
                                                <dt>Nama pemesan</dt>
                                                <dd>{{ auth()->user()->name }}</dd>
                                                <dt>Hotel</dt>
                                                <dd>{{ $itemBooking->kamar->hotel->nama_hotel ?? '-' }}</dd>
                                                <dt>Tipe kamar</dt>
                                                <dd>{{ $itemBooking->kamar->tipe_kamar ?? '-' }}</dd>
                                                <dt>Check-in</dt>
                                                <dd>{{ $itemBooking->check_in }}</dd>
                                                <dt>Check-out</dt>
                                                <dd>{{ $itemBooking->check_out }}</dd>
                                                <dt>Total malam</dt>
                                                <dd>{{ $itemBooking->total_malam }} malam</dd>
                                                <dt>Total harga</dt>
                                                <dd>Rp{{ number_format($itemBooking->total_harga, 0, ',', '.') }}</dd>
                                                <dt>Status</dt>
                                                <dd>{{ $itemBooking->status === 'checkout' ? 'Sudah checkout' : ucfirst($itemBooking->status) }}</dd>
                                                <dt>Nomor kamar</dt>
                                                <dd>
                                                    @if(in_array($itemBooking->status, ['dikonfirmasi', 'checkout'], true))
                                                        {{ $itemBooking->unitKamar->nomor_kamar ?? 'Belum ditentukan' }}
                                                    @elseif($itemBooking->status === 'pending')
                                                        Ditentukan setelah booking dikonfirmasi
                                                    @else
                                                        Belum ditentukan
                                                    @endif
                                                </dd>
                                                <dt>Catatan admin</dt>
                                                <dd>{{ $itemBooking->catatan_admin ?: 'Belum ada catatan dari admin.' }}</dd>
                                            </dl>
                                        </div>
                                    </details>
                                    @if(in_array($itemBooking->status, ['dikonfirmasi', 'checkout'], true))
                                        <div class="small text-muted mt-1">Nomor kamar: {{ $itemBooking->unitKamar->nomor_kamar ?? 'belum ditentukan' }}</div>
                                    @elseif($itemBooking->status === 'pending')
                                        <div class="small text-muted mt-1">Nomor kamar ditentukan setelah booking dikonfirmasi.</div>
                                    @endif
                                </td>
                                <td>{{ $itemBooking->check_in }} — {{ $itemBooking->check_out }}</td>
                                <td>Rp{{ number_format($itemBooking->total_harga, 0, ',', '.') }}</td>
                                <td>
                                    <span class="stay-status stay-status-{{ $itemBooking->status }}">{{ $itemBooking->status === 'checkout' ? 'SUDAH CHECKOUT' : strtoupper($itemBooking->status) }}</span>
                                    @if($itemBooking->catatan_admin)<div class="small text-muted mt-1">{{ $itemBooking->catatan_admin }}</div>@endif
                                </td>
                                <td class="text-nowrap">
                                    @if($itemBooking->status === 'pending')
                                        <form action="{{ route('booking.cancel', $itemBooking) }}" method="POST" onsubmit="return confirm('Batalkan booking ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                        </form>
                                    @elseif($itemBooking->status === 'dikonfirmasi')
                                        <div class="d-flex flex-wrap gap-2">
                                            <form action="{{ route('booking.checkout', $itemBooking) }}" method="POST" onsubmit="return confirm('Checkout dari kamar sekarang?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-dark">Checkout sekarang</button>
                                            </form>
                                            <a href="{{ route('booking.receipt', $itemBooking) }}" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-print"></i> Cetak Bukti</a>
                                        </div>
                                    @elseif($itemBooking->status === 'checkout')
                                        <a href="{{ route('booking.receipt', $itemBooking) }}" class="btn btn-sm btn-outline-dark"><i class="fa-solid fa-print"></i> Cetak Bukti</a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">Booking kamu akan muncul di sini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endauth

@auth
    <script>
        document.querySelectorAll('.stay-booking-form').forEach((form) => {
            const checkIn = form.querySelector('[data-date-check-in]');
            const checkOut = form.querySelector('[data-date-check-out]');
            const estimate = form.querySelector('[data-price-estimate]');
            const hargaPerMalam = Number(form.querySelector('[data-harga-per-malam]').value);

            const updateEstimate = () => {
                if (!checkIn.value || !checkOut.value) {
                    estimate.textContent = 'Pilih tanggal untuk melihat estimasi harga.';
                    return;
                }

                const parseDate = (value) => {
                    const [year, month, day] = value.split('-').map(Number);
                    return Date.UTC(year, month - 1, day);
                };
                const totalMalam = (parseDate(checkOut.value) - parseDate(checkIn.value)) / 86400000;

                if (totalMalam < 1) {
                    estimate.textContent = 'Tanggal check-out harus setelah check-in.';
                    return;
                }

                const totalHarga = totalMalam * hargaPerMalam;
                estimate.textContent = `Estimasi ${totalMalam} malam · Rp${new Intl.NumberFormat('id-ID').format(totalHarga)}`;
            };

            checkIn.addEventListener('change', updateEstimate);
            checkOut.addEventListener('change', updateEstimate);
            updateEstimate();
        });
    </script>
@endauth
@endsection
